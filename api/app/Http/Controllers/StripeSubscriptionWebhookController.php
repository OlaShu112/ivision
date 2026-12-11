<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;
use Throwable;

class StripeSubscriptionWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionSettlementService $settlement
    ): JsonResponse {

        $secret = app(\App\Services\Payments\PlatformStripeCredentialService::class)->subscriptionWebhookSecret();

        if (!$secret) {
            return response()->json([
                'message' => 'Webhook is not configured.',
            ], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header(
                    'Stripe-Signature'
                ),
                $secret
            );

        } catch (
            UnexpectedValueException |
            SignatureVerificationException $exception
        ) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 400);
        }

        if (!\App\Services\SubscriptionLifecycleService::acceptsPaymentMode(
            $event->livemode
        )) {
            return response()->json([
                'received' => true,
                'ignored' => true,
            ]);
        }

        try {
            $settlement->handle($event);

            return response()->json([
                'received' => true,
            ]);

        } catch (Throwable $exception) {

            report($exception);

            return response()->json([
                'message' =>
                    'Subscription reconciliation required.',
            ], 500);
        }
    }
}
