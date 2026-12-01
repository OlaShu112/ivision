<?php

namespace App\Http\Controllers\Seller\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\WebsiteTemplateAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateEditorController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateAssignmentService $assignments
    ) {
    }

    private function currentStore(Request $request): Store
    {
        $store = $request->attributes->get('store');

        abort_unless(
            $store instanceof Store
            && $request->user() !== null
            && (int) $store->user_id === (int) $request->user()->id
            && $store->status === 'active',
            403
        );

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Current Website Draft
    |--------------------------------------------------------------------------
    */

    public function draft(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->assignments->getDraft(
                $store->id,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Website Editor Schema
    |--------------------------------------------------------------------------
    */

    public function schema(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->assignments->getDraftEditorSchema(
                $store->id,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Configuration Report
    |--------------------------------------------------------------------------
    */

    public function report(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->assignments->getDraftConfigurationReport(
                $store->id,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Publication Readiness
    |--------------------------------------------------------------------------
    */

    public function readiness(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->assignments->getPublicationReadiness(
                $store->id,
                $request->user()
            ),
        ]);
    }
}