<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainOrder;
use App\Services\Domains\Payments\DomainStripeCheckoutService;
use App\Services\Domains\Payments\DomainPaymentReadinessService;
use Illuminate\Http\Request;
use DomainException;

class DomainPaymentController extends Controller
{
    public function readiness(
        DomainPaymentReadinessService $readiness
    ) {
        try {
            $readiness->assertReady();

            $available = true;
        } catch (\RuntimeException | DomainException) {
            $available = false;
        }

        return response()->json([
            'data' => [
                'payment_available' => $available,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function checkout(
        Request $request,
        string $reference,
        DomainStripeCheckoutService $checkout
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
            'amount_minor' => ['prohibited'],
            'currency' => ['prohibited'],
            'user_id' => ['prohibited'],
            'stripe_account_id' => ['prohibited'],
        ]);

        try {
            $result = $checkout->create(
                $request->user(),
                $reference
            );
        } catch (DomainException $exception) {
            abort(422, $exception->getMessage());
        } catch (\RuntimeException) {
            abort(503, 'Payment service is unavailable.');
        }

        return response()->json([
            'data' => $result,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function status(
        Request $request,
        string $reference
    ) {
        $order = DomainOrder::query()
            ->where('user_id', $request->user()->id)
            ->where('reference', $reference)
            ->firstOrFail();

        $payment = $order->payments()
            ->latest('id')
            ->first();

        return response()->json([
            'data' => [
                'order_reference' => $order->reference,
                'order_status' => $order->status,
                'payment_status' => $payment?->status,
                'total_minor' => $order->total_minor,
                'currency' => $order->currency,
                'paid_at' => $order->paid_at,
                'completed_at' => $order->completed_at,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}
