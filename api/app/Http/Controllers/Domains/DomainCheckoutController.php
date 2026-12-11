<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Services\Domains\DomainCheckoutReviewService;
use Illuminate\Http\Request;
use DomainException;

class DomainCheckoutController extends Controller
{
    public function review(
        Request $request,
        DomainCheckoutReviewService $checkout
    ) {
        $data = $request->validate([
            'contact_id' => [
                'required',
                'integer',
                'min:1',
            ],
            'billing_country' => [
                'required',
                'in:GB',
            ],
            'buyer_type' => [
                'required',
                'in:individual,business',
            ],
            'user_id' => ['prohibited'],
            'total_minor' => ['prohibited'],
            'tax_minor' => ['prohibited'],
            'discount_minor' => ['prohibited'],
            'status' => ['prohibited'],
            'paid_at' => ['prohibited'],
        ]);

        try {
            $review = $checkout->review(
                $request->user(),
                $data['contact_id'],
                $data['billing_country'],
                $data['buyer_type']
            );
        } catch (DomainException $exception) {
            abort(422, $exception->getMessage());
        }

        return response()->json([
            'data' => $review,
        ])->header('Cache-Control', 'private, no-store');
    }
}
