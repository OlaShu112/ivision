<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\CommerceFinalisationService;
use Illuminate\Http\Request;

class CommerceFinalisationController extends Controller
{
    public function __construct(
        private CommerceFinalisationService $service
    ) {}

    public function archivePromotion(
        Request $request,
        int $id
    ) {
        $data = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->service->archivePromotion(
                $request->user(),
                $id,
                $data['reason']
            ),
        ]);
    }

    public function completeReturn(
        Request $request,
        int $id
    ) {
        $data = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->service->completeReturn(
                $request->user(),
                $id,
                $data['reason']
            ),
        ]);
    }
}
