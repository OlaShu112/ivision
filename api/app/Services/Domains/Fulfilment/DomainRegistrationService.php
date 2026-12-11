<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\Domain;
use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRegistrationAttempt;
use App\Models\DomainRegistrarCredential;
use App\Services\Domains\Registrars\ActiveRegistrarService;
use App\Services\Domains\Payments\DomainStripePaymentVerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;
use Throwable;

class DomainRegistrationService
{
    public function __construct(
        private readonly ActiveRegistrarService $registrars,
        private readonly NamecheapRegistrationService $registration,
        private readonly DomainFulfilmentEligibilityService $eligibility,
        private readonly DomainStripePaymentVerificationService $verification
    ) {}

    public function process(int $itemId): array
    {
        if (
            config('domains.enabled') !== true ||
            config('domains.registration_enabled') !== true ||
            config('domain-fulfilment.automatic_registration') !== true
        ) {
            throw new DomainException(
                'Automatic domain registration is disabled.'
            );
        }

        $item = DomainOrderItem::query()->findOrFail($itemId);

        $order = DomainOrder::query()
            ->findOrFail($item->domain_order_id);

        $payment = DomainPayment::query()
            ->where('domain_order_id', $order->id)
            ->sole();

        $this->eligibility->assertEligible($order, $payment);

        if ($item->status !== 'paid' || $item->domain_id) {
            throw new DomainException(
                'Domain item is not eligible for registration.'
            );
        }

        if (
            DomainRegistrationAttempt::query()
                ->where('domain_order_item_id', $itemId)
                ->exists()
        ) {
            return ['status' => 'already_claimed'];
        }

        $credential = $this->registrars->resolve('production');

        $parameters = $this->registration->parameters(
            $order,
            $item
        );

        /*
        |--------------------------------------------------------------------------
        | Fresh Stripe payment verification
        |--------------------------------------------------------------------------
        */

        $verified = $this->verification->verify(
            $payment,
            $payment->stripe_checkout_session_id
        );

        if (
            ($verified['state'] ?? null) !== 'paid' ||
            ($verified['disputed'] ?? null) !== false ||
            ($verified['refunded_minor'] ?? null) !== 0 ||
            ($verified['charge_id'] ?? null) !==
                $payment->stripe_charge_id ||
            ($verified['stripe_payment_intent_id'] ?? null) !==
                $payment->stripe_payment_intent_id
        ) {
            throw new DomainException(
                'Fresh payment verification failed.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Mandatory registrar cost protection
        |--------------------------------------------------------------------------
        */

        if (!class_exists(DomainRegistrarCostGuard::class)) {
            throw new DomainException(
                'Registrar cost protection is not installed.'
            );
        }

        app(DomainRegistrarCostGuard::class)
            ->assertAffordable($credential, $item);

        $availability = $this->registration->availability(
            $credential,
            $item->domain_name
        );

        if (!in_array(
            $availability,
            ['available', 'unavailable'],
            true
        )) {
            throw new DomainException(
                'Domain availability could not be verified.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Atomic registration claim
        |--------------------------------------------------------------------------
        */

        $attempt = DB::transaction(function () use (
            $order,
            $payment,
            $item,
            $credential,
            $availability
        ) {
            $lockedOrder = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $lockedPayment = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $lockedItem = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($item->id);

            $lockedCredential = DomainRegistrarCredential::query()
                ->lockForUpdate()
                ->findOrFail($credential->id);

            $this->eligibility->assertEligible(
                $lockedOrder,
                $lockedPayment
            );

            if (
                $lockedItem->status !== 'paid' ||
                $lockedItem->domain_id ||
                $lockedItem->domain_name !== $item->domain_name ||
                $lockedItem->registration_years !==
                    $item->registration_years ||
                $lockedItem->registrar_cost_minor !==
                    $item->registrar_cost_minor ||
                !$lockedCredential->is_active ||
                $lockedCredential->status !== 'verified' ||
                !$lockedCredential->verified_at ||
                $lockedCredential->environment !== 'production' ||
                $lockedCredential->credential_version !==
                    $credential->credential_version
            ) {
                throw new DomainException(
                    'Registration conditions have changed.'
                );
            }

            DB::select(
                'SELECT pg_advisory_xact_lock(hashtext(?))',
                ['production:' . $lockedItem->domain_name]
            );

            if (
                Domain::query()
                    ->where('environment', 'production')
                    ->where('domain_name', $lockedItem->domain_name)
                    ->exists()
            ) {
                throw new DomainException(
                    'Domain already exists in IVISION.'
                );
            }

            if (
                DomainRegistrationAttempt::query()
                    ->where('domain_order_item_id', $lockedItem->id)
                    ->exists()
            ) {
                return null;
            }

            if (
                DomainRegistrationAttempt::query()
                    ->where('environment', 'production')
                    ->where('domain_name', $lockedItem->domain_name)
                    ->whereIn('status', [
                        'pending',
                        'submitting',
                        'registered',
                        'requires_review',
                    ])
                    ->exists()
            ) {
                throw new DomainException(
                    'An existing registration requires resolution.'
                );
            }

            $unavailable = $availability === 'unavailable';

            $attempt = new DomainRegistrationAttempt();

            $attempt->forceFill([
                'reference' => (string) Str::uuid(),
                'domain_order_item_id' => $lockedItem->id,
                'domain_registrar_credential_id' =>
                    $lockedCredential->id,
                'credential_version' =>
                    $lockedCredential->credential_version,
                'domain_name' => $lockedItem->domain_name,
                'environment' => 'production',
                'status' => $unavailable
                    ? 'failed'
                    : 'submitting',
                'failure_code' => $unavailable
                    ? 'domain_unavailable_before_submission'
                    : null,
                'submitted_at' => $unavailable ? null : now(),
                'resolved_at' => $unavailable ? now() : null,
            ])->save();

            $lockedItem->forceFill([
                'status' => $unavailable
                    ? 'registration_failed'
                    : 'registering',
            ])->save();

            $lockedOrder->forceFill([
                'status' => 'processing',
            ])->save();

            return $attempt;
        });

        if (!$attempt) {
            return ['status' => 'already_claimed'];
        }

        if ($attempt->status === 'failed') {
            return [
                'status' => 'registration_failed',
                'attempt_id' => $attempt->id,
                'refund_eligible_for_review' => true,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | External registration submission
        |--------------------------------------------------------------------------
        |
        | Never automatically repeat an uncertain registrar submission.
        |
        */

        try {
            $result = $this->registration->register(
                $credential,
                $parameters
            );

            /*
             * Preserve registrar evidence before local fulfilment.
             */

            $attempt->forceFill([
                'registrar_domain_id' =>
                    $result['registrar_domain_id'],
                'registrar_order_id' =>
                    $result['registrar_order_id'],
                'registrar_transaction_id' =>
                    $result['registrar_transaction_id'],
                'response_snapshot' => $result,
            ])->save();

            return DB::transaction(function () use (
                $order,
                $payment,
                $item,
                $credential,
                $attempt,
                $result
            ) {
                $lockedOrder = DomainOrder::query()
                    ->lockForUpdate()
                    ->findOrFail($order->id);

                $lockedPayment = DomainPayment::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->id);

                $lockedItem = DomainOrderItem::query()
                    ->lockForUpdate()
                    ->findOrFail($item->id);

                $lockedAttempt = DomainRegistrationAttempt::query()
                    ->lockForUpdate()
                    ->findOrFail($attempt->id);

                $this->eligibility->assertEligible(
                    $lockedOrder,
                    $lockedPayment
                );

                if (
                    $lockedAttempt->status !== 'submitting' ||
                    $lockedItem->status !== 'registering' ||
                    $lockedItem->domain_id
                ) {
                    throw new DomainException(
                        'Registration requires reconciliation.'
                    );
                }

                /*
                 * Registration has been reported successful.
                 * Authoritative ownership and expiry must still
                 * be confirmed before activating the domain.
                 */

                $domain = new Domain();

                $domain->forceFill([
                    'reference' => (string) Str::uuid(),
                    'user_id' => $lockedOrder->user_id,
                    'domain_registrar_id' =>
                        $credential->domain_registrar_id,
                    'domain_extension_id' =>
                        $lockedItem->domain_extension_id,
                    'domain_contact_id' =>
                        $lockedOrder->domain_contact_id,
                    'domain_name' => $lockedItem->domain_name,
                    'environment' => 'production',
                    'registrar_domain_id' =>
                        $result['registrar_domain_id'],
                    'status' => 'pending_registration',
                    'auto_renew' => false,
                    'privacy_enabled' => false,
                    'registered_at' => null,
                    'expires_at' => null,
                    'last_synchronised_at' => null,
                ])->save();

                $lockedItem->forceFill([
                    'domain_id' => $domain->id,
                    'status' => 'registration_review',
                ])->save();

                $lockedAttempt->forceFill([
                    'status' => 'requires_review',
                    'failure_code' =>
                        'ownership_confirmation_required',
                ])->save();

                $lockedOrder->forceFill([
                    'status' => 'registration_review',
                ])->save();

                return [
                    'status' => 'requires_review',
                    'domain_id' => $domain->id,
                    'attempt_id' => $lockedAttempt->id,
                ];
            });

        } catch (Throwable $exception) {

            DB::transaction(function () use (
                $order,
                $item,
                $attempt
            ) {
                $lockedOrder = DomainOrder::query()
                    ->lockForUpdate()
                    ->findOrFail($order->id);

                $lockedItem = DomainOrderItem::query()
                    ->lockForUpdate()
                    ->findOrFail($item->id);

                $lockedAttempt = DomainRegistrationAttempt::query()
                    ->lockForUpdate()
                    ->findOrFail($attempt->id);

                if ($lockedAttempt->status !== 'submitting') {
                    return;
                }

                $lockedAttempt->forceFill([
                    'status' => 'requires_review',
                    'failure_code' =>
                        'registration_outcome_unconfirmed',
                ])->save();

                $lockedItem->forceFill([
                    'status' => 'registration_review',
                ])->save();

                if ($lockedOrder->status !== 'payment_review') {
                    $lockedOrder->forceFill([
                        'status' => 'registration_review',
                    ])->save();
                }
            });

            report(new DomainException(
                'Domain registration requires reconciliation.'
            ));

            return [
                'status' => 'requires_review',
                'attempt_id' => $attempt->id,
            ];
        }
    }
}
