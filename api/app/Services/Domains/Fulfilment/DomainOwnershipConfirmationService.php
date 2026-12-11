<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\Domain;
use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use App\Models\DomainRegistrarCredential;
use App\Services\Domains\Registrars\NamecheapApiService;
use App\Services\Domains\Payments\DomainStripePaymentVerificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use DomainException;

class DomainOwnershipConfirmationService
{
    public function __construct(
        private readonly NamecheapApiService $api,
        private readonly DomainStripePaymentVerificationService $payments,
        private readonly DomainOrderLifecycleService $lifecycle
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Confirm registrar ownership
    |--------------------------------------------------------------------------
    */

    public function confirm(int $attemptId): array
    {
        $attempt = DomainRegistrationAttempt::query()
            ->findOrFail($attemptId);

        $item = DomainOrderItem::query()
            ->findOrFail($attempt->domain_order_item_id);

        $order = DomainOrder::query()
            ->findOrFail($item->domain_order_id);

        $payment = DomainPayment::query()
            ->where('domain_order_id', $order->id)
            ->sole();

        $credential = DomainRegistrarCredential::query()
            ->findOrFail(
                $attempt->domain_registrar_credential_id
            );

        if ($attempt->status === 'registered') {
            return [
                'status' => 'already_registered',
                'attempt_id' => $attempt->id,
            ];
        }

        if (
            $attempt->status !== 'requires_review' ||
            $attempt->failure_code !==
                'ownership_confirmation_required' ||
            !$attempt->submitted_at ||
            !$attempt->registrar_domain_id ||
            !$item->domain_id ||
            $item->status !== 'registration_review' ||
            $attempt->environment !== 'production' ||
            $attempt->domain_name !== $item->domain_name ||
            $credential->environment !== 'production' ||
            !$credential->is_active ||
            $credential->status !== 'verified' ||
            !$credential->verified_at ||
            $credential->credential_version !==
                $attempt->credential_version
        ) {
            throw new DomainException(
                'Registration is not eligible for automatic confirmation.'
            );
        }

        $this->assertPayment($order, $payment);

        /*
        |--------------------------------------------------------------------------
        | Retrieve authoritative registrar information
        |--------------------------------------------------------------------------
        */

        $xml = $this->api->request(
            $credential,
            'namecheap.domains.getInfo',
            [
                'DomainName' => $item->domain_name,
            ]
        );

        $evidence = $this->parseOwnership(
            $xml,
            $item->domain_name,
            (string) $attempt->registrar_domain_id,
            (string) $credential->account_username
        );

        /*
         * Newly registered domains must have a creation date
         * consistent with the original registration submission.
         */

        $submitted = CarbonImmutable::instance(
            $attempt->submitted_at
        )->utc()->startOfDay();

        $created = CarbonImmutable::parse(
            $evidence['registered_at'],
            'UTC'
        );

        $expires = CarbonImmutable::parse(
            $evidence['expires_at'],
            'UTC'
        );

        if (
            $created->lt($submitted->subDay()) ||
            $created->gt(now('UTC')->addDay()->startOfDay()) ||
            $expires->lt(
                $created
                    ->addYearsNoOverflow(
                        (int) $item->registration_years
                    )
                    ->subDay()
            )
        ) {
            throw new DomainException(
                'Registrar registration dates require investigation.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Reverify Stripe payment before activation
        |--------------------------------------------------------------------------
        */

        $verified = $this->payments->verify(
            $payment,
            $payment->stripe_checkout_session_id
        );

        if (
            ($verified['state'] ?? null) !== 'paid' ||
            ($verified['disputed'] ?? null) !== false ||
            ($verified['refunded_minor'] ?? null) !== 0 ||
            ($verified['charge_id'] ?? null) !==
                $payment->stripe_charge_id ||
            ($verified['stripe_payment_intent_id'] ?? null)
                !== $payment->stripe_payment_intent_id
        ) {
            throw new DomainException(
                'Current Stripe payment evidence requires review.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Activate the verified domain atomically
        |--------------------------------------------------------------------------
        */

        $result = DB::transaction(function () use (
            $order,
            $payment,
            $item,
            $attempt,
            $credential,
            $evidence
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

            $lockedCredential = DomainRegistrarCredential::query()
                ->lockForUpdate()
                ->findOrFail($credential->id);

            $this->assertPayment(
                $lockedOrder,
                $lockedPayment
            );

            if ($lockedAttempt->status === 'registered') {
                return [
                    'status' => 'already_registered',
                    'attempt_id' => $lockedAttempt->id,
                ];
            }

            if (
                $lockedAttempt->status !== 'requires_review' ||
                $lockedAttempt->failure_code !==
                    'ownership_confirmation_required' ||
                $lockedItem->status !== 'registration_review' ||
                $lockedItem->domain_id !== $item->domain_id ||
                $lockedItem->domain_name !== $item->domain_name ||
                $lockedItem->registration_years !==
                    $item->registration_years ||
                $lockedAttempt->registrar_domain_id !==
                    $attempt->registrar_domain_id ||
                $lockedAttempt->credential_version !==
                    $credential->credential_version ||
                $lockedCredential->credential_version !==
                    $credential->credential_version ||
                !$lockedCredential->is_active ||
                $lockedCredential->status !== 'verified' ||
                !$lockedCredential->verified_at ||
                $lockedCredential->environment !== 'production' ||
                $lockedPayment->stripe_charge_id !==
                    $payment->stripe_charge_id ||
                $lockedPayment->stripe_payment_intent_id !==
                    $payment->stripe_payment_intent_id ||
                $lockedPayment->stripe_account_id !==
                    $payment->stripe_account_id ||
                DomainRefund::query()
                    ->where(
                        'domain_payment_id',
                        $lockedPayment->id
                    )
                    ->exists()
            ) {
                throw new DomainException(
                    'Domain activation conditions have changed.'
                );
            }

            $domain = Domain::query()
                ->lockForUpdate()
                ->findOrFail($lockedItem->domain_id);

            if (
                $domain->status !== 'pending_registration' ||
                $domain->environment !== 'production' ||
                $domain->domain_name !== $lockedItem->domain_name ||
                (string) $domain->registrar_domain_id !==
                    $evidence['registrar_domain_id'] ||
                (int) $domain->user_id !==
                    (int) $lockedOrder->user_id ||
                (int) $domain->domain_registrar_id !==
                    (int) $lockedCredential->domain_registrar_id ||
                (int) $domain->domain_extension_id !==
                    (int) $lockedItem->domain_extension_id ||
                (int) $domain->domain_contact_id !==
                    (int) $lockedOrder->domain_contact_id
            ) {
                throw new DomainException(
                    'Local domain ownership mismatch.'
                );
            }

            $domain->forceFill([
                'status' => 'active',
                'registered_at' => $evidence['registered_at'],
                'expires_at' => $evidence['expires_at'],
                'privacy_enabled' => $evidence['privacy_enabled'],
                'last_synchronised_at' => now(),
            ])->save();

            $lockedItem->forceFill([
                'status' => 'registered',
                'registered_at' => $evidence['registered_at'],
            ])->save();

            $snapshot = $lockedAttempt->response_snapshot ?? [];

            $snapshot['ownership_confirmation'] = $evidence;

            $lockedAttempt->forceFill([
                'status' => 'registered',
                'failure_code' => null,
                'resolved_at' => now(),
                'response_snapshot' => $snapshot,
            ])->save();

            return [
                'status' => 'registered',
                'domain_id' => $domain->id,
                'attempt_id' => $lockedAttempt->id,
                'domain_name' => $domain->domain_name,
                'expires_at' => $evidence['expires_at'],
            ];
        });

        $this->lifecycle->refresh($order->id);

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate local payment evidence
    |--------------------------------------------------------------------------
    */

    private function assertPayment(
        DomainOrder $order,
        DomainPayment $payment
    ): void {

        if (
            $order->environment !== 'production' ||
            $order->currency !== 'GBP' ||
            !$order->paid_at ||
            !$order->confirmed_at ||
            !in_array($order->status, [
                'paid',
                'processing',
                'registration_review',
            ], true) ||
            $payment->status !== 'paid' ||
            $payment->stripe_environment !== 'live' ||
            $payment->currency !== 'GBP' ||
            !$payment->settled_at ||
            !$payment->stripe_checkout_session_id ||
            !$payment->stripe_payment_intent_id ||
            !$payment->stripe_charge_id ||
            $payment->amount_minor !== $order->total_minor ||
            $payment->refunded_minor !== 0 ||
            $payment->reconciliation_status !== 'reconciled' ||
            ($payment->settlement_snapshot['disputed'] ?? null)
                !== false
        ) {
            throw new DomainException(
                'Payment is not eligible for domain activation.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Parse authoritative Namecheap ownership evidence
    |--------------------------------------------------------------------------
    */

    public function parseOwnership(
        \SimpleXMLElement $xml,
        string $domain,
        string $registrarId,
        string $account
    ): array {

        $nodes = $xml->xpath(
            '//*[local-name()="DomainGetInfoResult"]'
        ) ?: [];

        if (count($nodes) !== 1) {
            throw new DomainException(
                'Registrar ownership evidence unavailable.'
            );
        }

        $result = $nodes[0];

        if (
            !in_array(
                strtolower((string) $result['Status']),
                ['ok', 'locked'],
                true
            ) ||
            strtolower((string) $result['DomainName']) !==
                strtolower($domain) ||
            !ctype_digit($registrarId) ||
            (string) $result['ID'] !== $registrarId ||
            strtolower((string) $result['IsOwner']) !== 'true' ||
            strtolower((string) $result['OwnerName']) !==
                strtolower($account)
        ) {
            throw new DomainException(
                'Registrar ownership could not be confirmed.'
            );
        }

        $created = $result->xpath(
            './*[local-name()="DomainDetails"]'
            . '/*[local-name()="CreatedDate"]'
        ) ?: [];

        $expires = $result->xpath(
            './*[local-name()="DomainDetails"]'
            . '/*[local-name()="ExpiredDate"]'
        ) ?: [];

        if (
            count($created) !== 1 ||
            count($expires) !== 1
        ) {
            throw new DomainException(
                'Registrar dates are unavailable.'
            );
        }

        $registeredAt = $this->parseDate(
            (string) $created[0]
        );

        $expiresAt = $this->parseDate(
            (string) $expires[0]
        );

        if (
            $expiresAt->lte($registeredAt) ||
            $expiresAt->lte(now('UTC'))
        ) {
            throw new DomainException(
                'Registrar expiry date is invalid.'
            );
        }

        $privacy = $result->xpath(
            './*[local-name()="Whoisguard"]'
        ) ?: [];

        $privacyEnabled = count($privacy) === 1 &&
            strtolower(
                (string) $privacy[0]['Enabled']
            ) === 'true';

        return [
            'domain_name' => strtolower($domain),
            'registrar_domain_id' => $registrarId,
            'ownership_verified' => true,
            'registered_at' => $registeredAt->toDateTimeString(),
            'expires_at' => $expiresAt->toDateTimeString(),
            'privacy_enabled' => $privacyEnabled,
            'verified_at' => now()->toIso8601String(),
        ];
    }

    private function parseDate(
        string $value
    ): CarbonImmutable {

        $value = trim($value);

        if (
            !preg_match(
                '/^([0-9]{1,2})\/([0-9]{1,2})\/([0-9]{4})$/D',
                $value,
                $matches
            ) ||
            !checkdate(
                (int) $matches[1],
                (int) $matches[2],
                (int) $matches[3]
            )
        ) {
            throw new DomainException(
                'Unsupported registrar date format.'
            );
        }

        return CarbonImmutable::create(
            (int) $matches[3],
            (int) $matches[1],
            (int) $matches[2],
            0,
            0,
            0,
            'UTC'
        );
    }
}
