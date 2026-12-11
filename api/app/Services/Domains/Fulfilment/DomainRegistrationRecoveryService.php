<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\Domain;
use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use App\Models\DomainRegistrarCredential;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;

class DomainRegistrationRecoveryService
{
    public function __construct(
        private readonly DomainOwnershipConfirmationService $ownership
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Recover an interrupted registration
    |--------------------------------------------------------------------------
    */

    public function recover(int $attemptId): array
    {
        $attempt = DomainRegistrationAttempt::query()
            ->findOrFail($attemptId);

        if ($attempt->status === 'registered') {
            return [
                'status' => 'already_registered',
                'attempt_id' => $attempt->id,
            ];
        }

        if (
            $attempt->status !== 'requires_review' ||
            $attempt->environment !== 'production' ||
            !$attempt->submitted_at
        ) {
            throw new DomainException(
                'Registration is not eligible for recovery.'
            );
        }

        /*
         * Never infer successful registration from
         * domain availability alone.
         */

        if (!$this->hasSuccessfulEvidence($attempt)) {
            return [
                'status' => 'manual_review_required',
                'attempt_id' => $attempt->id,
                'reason' => 'successful_registration_evidence_missing',
            ];
        }

        $candidate = DomainOrderItem::query()
            ->findOrFail($attempt->domain_order_item_id);

        /*
        |--------------------------------------------------------------------------
        | Reconstruct the local registration record
        |--------------------------------------------------------------------------
        */

        $result = DB::transaction(function () use (
            $attempt,
            $candidate
        ) {

            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($candidate->domain_order_id);

            $payment = DomainPayment::query()
                ->where('domain_order_id', $order->id)
                ->lockForUpdate()
                ->sole();

            $item = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($candidate->id);

            $lockedAttempt = DomainRegistrationAttempt::query()
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if ($lockedAttempt->status === 'registered') {
                return [
                    'status' => 'already_registered',
                    'attempt_id' => $lockedAttempt->id,
                ];
            }

            $credential = DomainRegistrarCredential::query()
                ->lockForUpdate()
                ->findOrFail(
                    $lockedAttempt->domain_registrar_credential_id
                );

            if (
                $lockedAttempt->status !== 'requires_review' ||
                $lockedAttempt->environment !== 'production' ||
                !$lockedAttempt->submitted_at ||
                !$this->hasSuccessfulEvidence($lockedAttempt) ||
                (int) $lockedAttempt->domain_order_item_id !==
                    (int) $item->id ||
                (int) $item->domain_order_id !==
                    (int) $order->id ||
                $lockedAttempt->domain_name !==
                    $item->domain_name ||
                $item->status !== 'registration_review' ||
                $item->registered_at ||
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
                $payment->amount_minor !==
                    $order->total_minor ||
                $payment->refunded_minor !== 0 ||
                $payment->reconciliation_status !==
                    'reconciled' ||
                $credential->environment !== 'production' ||
                !$credential->is_active ||
                $credential->status !== 'verified' ||
                !$credential->verified_at ||
                $credential->credential_version !==
                    $lockedAttempt->credential_version
            ) {
                throw new DomainException(
                    'Registration recovery conditions are not satisfied.'
                );
            }

            $snapshot = $payment->settlement_snapshot;

            if (
                !is_array($snapshot) ||
                ($snapshot['state'] ?? null) !== 'paid' ||
                ($snapshot['disputed'] ?? null) !== false ||
                ($snapshot['refunded_minor'] ?? null) !== 0 ||
                ($snapshot['charge_id'] ?? null) !==
                    $payment->stripe_charge_id ||
                ($snapshot['stripe_payment_intent_id'] ?? null)
                    !== $payment->stripe_payment_intent_id
            ) {
                throw new DomainException(
                    'Payment evidence requires investigation.'
                );
            }

            if (
                DomainRefund::query()
                    ->where('domain_payment_id', $payment->id)
                    ->exists()
            ) {
                throw new DomainException(
                    'Existing refund activity prevents automatic recovery.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent concurrent recovery of the same domain
            |--------------------------------------------------------------------------
            */

            DB::select(
                'SELECT pg_advisory_xact_lock(hashtext(?))',
                ['production:' . $item->domain_name]
            );

            $conflictingAttempt =
                DomainRegistrationAttempt::query()
                    ->where('environment', 'production')
                    ->where('domain_name', $item->domain_name)
                    ->where('id', '!=', $lockedAttempt->id)
                    ->whereIn('status', [
                        'pending',
                        'submitting',
                        'registered',
                        'requires_review',
                    ])
                    ->exists();

            if ($conflictingAttempt) {
                throw new DomainException(
                    'Conflicting domain registration exists.'
                );
            }

            $domain = Domain::query()
                ->where('environment', 'production')
                ->where('domain_name', $item->domain_name)
                ->lockForUpdate()
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Validate an existing local domain
            |--------------------------------------------------------------------------
            */

            if ($domain) {

                if (
                    $domain->status !== 'pending_registration' ||
                    (int) $domain->user_id !==
                        (int) $order->user_id ||
                    (int) $domain->domain_registrar_id !==
                        (int) $credential->domain_registrar_id ||
                    (int) $domain->domain_extension_id !==
                        (int) $item->domain_extension_id ||
                    (int) $domain->domain_contact_id !==
                        (int) $order->domain_contact_id ||
                    (string) $domain->registrar_domain_id !==
                        (string) $lockedAttempt->registrar_domain_id ||
                    $domain->registered_at ||
                    $domain->expires_at ||
                    (
                        $item->domain_id &&
                        (int) $item->domain_id !==
                            (int) $domain->id
                    )
                ) {
                    throw new DomainException(
                        'Existing domain record conflicts with recovery.'
                    );
                }

                if (
                    DomainOrderItem::query()
                        ->where('domain_id', $domain->id)
                        ->where('id', '!=', $item->id)
                        ->exists()
                ) {
                    throw new DomainException(
                        'Domain is linked to another order item.'
                    );
                }

            } else {

                if ($item->domain_id) {
                    throw new DomainException(
                        'Existing domain association is inconsistent.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Reconstruct the missing local domain
                |--------------------------------------------------------------------------
                */

                $domain = new Domain();

                $domain->forceFill([
                    'reference' => (string) Str::uuid(),
                    'user_id' => $order->user_id,
                    'domain_registrar_id' =>
                        $credential->domain_registrar_id,
                    'domain_extension_id' =>
                        $item->domain_extension_id,
                    'domain_contact_id' =>
                        $order->domain_contact_id,
                    'domain_name' => $item->domain_name,
                    'environment' => 'production',
                    'registrar_domain_id' =>
                        $lockedAttempt->registrar_domain_id,
                    'status' => 'pending_registration',
                    'auto_renew' => false,
                    'privacy_enabled' => false,
                    'registered_at' => null,
                    'expires_at' => null,
                    'last_synchronised_at' => null,
                ])->save();
            }

            $item->forceFill([
                'domain_id' => $domain->id,
                'status' => 'registration_review',
            ])->save();

            $evidence = $lockedAttempt->response_snapshot;

            $evidence['local_recovery'] = [
                'domain_id' => $domain->id,
                'recovered_at' => now()->toIso8601String(),
            ];

            $lockedAttempt->forceFill([
                'status' => 'requires_review',
                'failure_code' =>
                    'ownership_confirmation_required',
                'response_snapshot' => $evidence,
            ])->save();

            $order->forceFill([
                'status' => 'registration_review',
            ])->save();

            return [
                'status' => 'ownership_confirmation_required',
                'attempt_id' => $lockedAttempt->id,
                'domain_id' => $domain->id,
            ];
        });

        if ($result['status'] === 'already_registered') {
            return $result;
        }

        /*
         * Confirm registrar ownership and current payment
         * evidence before activating the recovered domain.
         */

        return $this->ownership->confirm(
            $result['attempt_id']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate preserved successful registration evidence
    |--------------------------------------------------------------------------
    */

    public function hasSuccessfulEvidence(
        DomainRegistrationAttempt $attempt
    ): bool {

        $snapshot = $attempt->response_snapshot;

        if (!is_array($snapshot)) {
            return false;
        }

        $domainId = (string) $attempt->registrar_domain_id;

        $orderId = (string) $attempt->registrar_order_id;

        $transactionId =
            (string) $attempt->registrar_transaction_id;

        foreach ([
            $domainId,
            $orderId,
            $transactionId,
        ] as $identifier) {

            if (
                !ctype_digit($identifier) ||
                ltrim($identifier, '0') === ''
            ) {
                return false;
            }
        }

        return
            strtolower(
                (string) ($snapshot['domain_name'] ?? '')
            ) === strtolower($attempt->domain_name) &&

            (string) ($snapshot['registrar_domain_id'] ?? '')
                === $domainId &&

            (string) ($snapshot['registrar_order_id'] ?? '')
                === $orderId &&

            (string) ($snapshot['registrar_transaction_id'] ?? '')
                === $transactionId;
    }
}
