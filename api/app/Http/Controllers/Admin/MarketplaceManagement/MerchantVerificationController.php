<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\MerchantVerificationRequest;
use App\Services\MarketplaceManagement\MerchantVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantVerificationController extends Controller
{
    public function __construct(
        private readonly MerchantVerificationService $verification
    ) {
    }

    private function success(
        string $message,
        mixed $data,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public function index(
        Request $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Verification history retrieved successfully.',
            $this->verification->history(
                $request->user(),
                $merchant
            )
        );
    }

    public function show(
        Request $request,
        int $merchant,
        int $application
    ): JsonResponse {
        return $this->success(
            'Verification application retrieved successfully.',
            $this->verification->details(
                $request->user(),
                $merchant,
                $application
            )
        );
    }

    public function submit(
        MerchantVerificationRequest $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Verification application submitted successfully.',
            $this->verification->submit(
                $request->user(),
                $merchant,
                $request->validated()
            ),
            201
        );
    }

    public function approve(
        MerchantVerificationRequest $request,
        int $merchant,
        int $application
    ): JsonResponse {
        return $this->success(
            'Merchant verification approved successfully.',
            $this->verification->review(
                $request->user(),
                $merchant,
                $application,
                'approved',
                $request->validated()
            )
        );
    }

    public function reject(
        MerchantVerificationRequest $request,
        int $merchant,
        int $application
    ): JsonResponse {
        return $this->success(
            'Merchant verification rejected successfully.',
            $this->verification->review(
                $request->user(),
                $merchant,
                $application,
                'rejected',
                $request->validated()
            )
        );
    }
}
