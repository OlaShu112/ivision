<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\CommerceCompletionService;
use Illuminate\Http\Request;

class CommerceCompletionController extends Controller
{
    public function __construct(
        private CommerceCompletionService $commerce
    ) {}

    private function success($data, int $status = 200)
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $status);
    }

    public function cancelOrder(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->commerce->requestCancellation(
                $request->user(),
                $id,
                $data['reason']
            ),
            201
        );
    }

    public function createReturn(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
            'items' => [
                'required', 'array', 'min:1', 'max:100',
            ],
            'items.*.order_item_id' => [
                'required', 'integer', 'distinct',
            ],
            'items.*.quantity' => [
                'required', 'integer', 'min:1',
                'max:1000000',
            ],
        ]);

        return $this->success(
            $this->commerce->createReturn(
                $request->user(), $id, $data
            ),
            201
        );
    }

    public function receiveReturn(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
            'all_items_received' => [
                'required', 'accepted',
            ],
        ]);

        return $this->success(
            $this->commerce->receiveReturn(
                $request->user(),
                $id,
                $data['reason']
            )
        );
    }

    public function moderateReview(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => [
                'required', 'in:published,hidden,removed',
            ],
            'moderation_version' => [
                'required', 'integer', 'min:0',
            ],
            'reason' => [
                'required', 'string', 'min:10', 'max:2000',
            ],
        ]);

        return $this->success(
            $this->commerce->moderateReview(
                $request->user(), $id, $data
            )
        );
    }
}
