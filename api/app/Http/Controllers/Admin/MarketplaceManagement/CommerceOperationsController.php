<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\CommerceOperationsService;
use Illuminate\Http\Request;

class CommerceOperationsController extends Controller
{
    public function __construct(
        private CommerceOperationsService $operations
    ) {}

    private function success($data, int $status = 200)
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $status);
    }

    public function capabilities(Request $request)
    {
        return $this->success(
            $this->operations->capabilities($request->user())
        );
    }

    public function updatePrice(Request $request, int $id)
    {
        $data = $request->validate([
            'price' => [
                'required', 'numeric',
                'decimal:0,2', 'min:0',
                'max:99999999.99',
            ],
            'expected_price' => [
                'required', 'numeric',
                'decimal:0,2', 'min:0',
                'max:99999999.99',
            ],
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->operations->updatePrice(
                $request->user(), $id, $data
            )
        );
    }

    public function priceHistory(Request $request, int $id)
    {
        return $this->success(
            $this->operations->priceHistory(
                $request->user(), $id
            )
        );
    }

    private function promotionData(Request $request): array
    {
        return $request->validate([
            'code' => [
                'required', 'string', 'max:100',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'type' => ['required', 'in:percent,fixed'],
            'value' => [
                'required', 'numeric',
                'decimal:0,2', 'min:0.01',
                'max:99999999.99',
            ],
            'min_subtotal' => [
                'nullable', 'numeric',
                'decimal:0,2', 'min:0',
                'max:99999999.99',
            ],
            'usage_limit' => [
                'nullable', 'integer', 'min:1',
                'max:1000000000',
            ],
            'expires_at' => ['nullable', 'date'],
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);
    }

    public function createPromotion(Request $request)
    {
        return $this->success(
            $this->operations->savePromotion(
                $request->user(),
                null,
                $this->promotionData($request)
            ),
            201
        );
    }

    public function updatePromotion(Request $request, int $id)
    {
        return $this->success(
            $this->operations->savePromotion(
                $request->user(),
                $id,
                $this->promotionData($request)
            )
        );
    }

    public function promotionStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->operations->promotionStatus(
                $request->user(), $id, $data
            )
        );
    }

    public function updateOrder(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => [
                'required',
                'in:processing,shipped,delivered',
            ],
            'tracking_number' => [
                'nullable', 'string', 'max:100',
            ],
            'payment_status' => ['prohibited'],
        ]);

        return $this->success(
            $this->operations->updateOrder(
                $request->user(), $id, $data
            )
        );
    }

    public function returnDecision(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->operations->returnDecision(
                $request->user(), $id, $data
            )
        );
    }

    public function requestRefund(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->operations->requestRefund(
                $request->user(), $id, $data
            ),
            201
        );
    }
}
