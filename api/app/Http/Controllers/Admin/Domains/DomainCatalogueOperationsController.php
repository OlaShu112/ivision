<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Services\Domains\DomainExtensionSynchronisationService;
use App\Services\Domains\DomainRegistrarPricingService;
use App\Services\Domains\DomainAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DomainCatalogueOperationsController extends Controller
{
    public function synchronise(
        Request $request,
        DomainExtensionSynchronisationService $service
    ): JsonResponse {
        try {
            $result = $service->synchronise(
                $request->user()->id
            );

            return response()->json([
                'message' =>
                    'Domain extension catalogue synchronised.',
                'data' => $result,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    'Unable to synchronise the registrar catalogue.',
            ], 502);
        }
    }

    public function pricing(
        Request $request,
        DomainRegistrarPricingService $service
    ): JsonResponse {
        $validated = $request->validate([
            'extension' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        try {
            return response()->json([
                'data' => $service->retrieve(
                    $validated['extension']
                ),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    'Unable to retrieve registrar pricing.',
            ], 502);
        }
    }

    public function availability(
        Request $request,
        DomainAvailabilityService $service
    ): JsonResponse {
        $validated = $request->validate([
            'domains' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],
            'domains.*' => [
                'required',
                'string',
                'max:253',
            ],
        ]);

        try {
            return response()->json([
                'data' => $service->check(
                    $validated['domains']
                ),
            ])->header('Cache-Control', 'no-store');
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    'Domain availability is temporarily unavailable.',
            ], 502);
        }
    }
}
