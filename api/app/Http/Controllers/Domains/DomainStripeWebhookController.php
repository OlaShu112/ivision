<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPayment;
use App\Models\DomainPaymentWebhookEvent;
use App\Services\Domains\Payments\DomainStripeSettlementConnection;
use App\Services\Domains\Payments\DomainPaymentSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;
use DomainException;
use Throwable;

class DomainStripeWebhookController extends Controller
{
    public function handle(
        Request $request,
        DomainStripeSettlementConnection $connection,
        DomainPaymentSettlementService $settlement
    ) {
        $payload = $request->getContent();

        $signature = $request->header('Stripe-Signature');

        if (
            !$signature ||
            strlen($payload) > 1048576
        ) {
            return response()->json([
                'message' => 'Invalid webhook request.',
            ], 400);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $connection->webhookSecret(),
                300
            );
        } catch (
            SignatureVerificationException |
            UnexpectedValueException
        ) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 400);
        } catch (DomainException) {
            return response()->json([
                'message' => 'Webhook configuration unavailable.',
            ], 503);
        }

        if (
            $event->livemode !== $connection->livemode() ||
            !empty($event->account)
        ) {
            return response()->json([
                'message' => 'Invalid webhook environment.',
            ], 400);
        }

        $supported = [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ];

        if (!in_array($event->type, $supported, true)) {
            return response()->json([
                'received' => true,
                'ignored' => true,
            ]);
        }

        $session = $event->data->object;

        if (
            ($session->metadata->purchase_type ?? null)
                !== 'domain'
        ) {
            return response()->json([
                'received' => true,
                'ignored' => true,
            ]);
        }

        $reference =
            $session->metadata->domain_payment_reference
            ?? null;

        if (
            !is_string($reference) ||
            !\Illuminate\Support\Str::isUuid($reference)
        ) {
            return response()->json([
                'message' => 'Invalid payment reference.',
            ], 400);
        }

        try {
            $accountId = $connection->accountId();

            DB::table('domain_payment_webhook_events')
                ->insertOrIgnore([
                    'stripe_event_id' => $event->id,
                    'stripe_account_id' => $accountId,
                    'event_type' => $event->type,
                    'livemode' => $connection->livemode(),
                    'object_id' => $session->id,
                    'status' => 'received',
                    'attempts' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            $record = DomainPaymentWebhookEvent::query()
                ->where('stripe_event_id', $event->id)
                ->firstOrFail();

            if (
                $record->stripe_account_id !== $accountId ||
                (bool) $record->livemode !== $connection->livemode() ||
                $record->object_id !== $session->id ||
                $record->event_type !== $event->type
            ) {
                throw new DomainException(
                    'Webhook event identity conflict.'
                );
            }

            if ($record->status === 'processed') {
                return response()->json([
                    'received' => true,
                    'duplicate' => true,
                ]);
            }

            $record->increment('attempts');

            $payment = DomainPayment::query()
                ->where('reference', $reference)
                ->where('stripe_environment', $connection->environment())
                ->where('stripe_account_id', $accountId)
                ->firstOrFail();

            $result = $settlement->reconcile(
                $payment,
                $session->id
            );

            DB::table('domain_payment_webhook_events')
                ->where('id', $record->id)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'failure_code' => null,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'received' => true,
            ]);

        } catch (Throwable $exception) {
            DB::table('domain_payment_webhook_events')
                ->where('stripe_event_id', $event->id)
                ->where('status', '!=', 'processed')
                ->update([
                    'status' => 'failed',
                    'failure_code' => 'settlement_failed',
                    'updated_at' => now(),
                ]);

            Log::warning('Domain webhook settlement failed.', [
                'stripe_event_id' => $event->id,
                'exception_type' => get_class($exception),
            ]);

            return response()->json([
                'message' => 'Payment reconciliation required.',
            ], 503);
        }
    }
}
