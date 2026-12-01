<?php

namespace App\Http\Controllers\Seller\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\WebsiteTemplateAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateAssignmentController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateAssignmentService $assignments
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticated Business
    |--------------------------------------------------------------------------
    */

    private function currentStore(Request $request): Store
    {
        $store = $request->attributes->get('store');

        abort_unless(
            $store instanceof Store
            && $request->user() !== null
            && (int) $store->user_id === (int) $request->user()->id
            && $store->status === 'active',
            403,
            'An authorised active business is required.'
        );

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Business Website Assignments
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,

            'data' => $this->assignments->getStoreAssignments(
                $store->id,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Select Website Template
    |--------------------------------------------------------------------------
    */

    public function select(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        $data = $request->validate([
            'template_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'version_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $this->assignments->selectTemplate(
            $store->id,
            (int) $data['template_id'],
            $request->user(),
            isset($data['version_id'])
                ? (int) $data['version_id']
                : null
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Website template selected successfully.',

            'data' => $this->assignments->getDraft(
                $store->id,
                $request->user()
            ),

            'publication_enabled' => false,
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Switch Compatibility Report
    |--------------------------------------------------------------------------
    */

    public function switchReport(
        Request $request,
        int $template
    ): JsonResponse {
        $store = $this->currentStore($request);

        $data = $request->validate([
            'version_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        return response()->json([
            'success' => true,

            'data' => $this->assignments->getTemplateSwitchReport(
                $store->id,
                $template,
                $request->user(),
                isset($data['version_id'])
                    ? (int) $data['version_id']
                    : null
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Switch Website Template
    |--------------------------------------------------------------------------
    */

    public function switch(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        $data = $request->validate([
            'template_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'version_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'confirmed' => [
                'required',
                'accepted',
            ],
        ]);

        $this->assignments->switchTemplate(
            $store->id,
            (int) $data['template_id'],
            $request->user(),
            isset($data['version_id'])
                ? (int) $data['version_id']
                : null
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Website template draft switched successfully.',

            'data' => $this->assignments->getDraft(
                $store->id,
                $request->user()
            ),

            'publication_enabled' => false,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Website Draft Configuration
    |--------------------------------------------------------------------------
    */

    public function updateConfiguration(
        Request $request
    ): JsonResponse {
        $store = $this->currentStore($request);

        $data = $request->validate([
            'configuration' => [
                'required',
                'array',
            ],

            'expected_fingerprint' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/',
            ],
        ]);

        $this->assignments->updateDraftConfiguration(
            $store->id,
            $request->user(),
            $data['configuration'],
            $data['expected_fingerprint']
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Website draft configuration saved successfully.',

            'data' => $this->assignments->getDraft(
                $store->id,
                $request->user()
            ),

            'publication_enabled' => false,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Published Website Information
    |--------------------------------------------------------------------------
    */

    public function published(
        Request $request
    ): JsonResponse {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,

            'data' => $this->assignments->getPublished(
                $store->id,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Unpublished Changes
    |--------------------------------------------------------------------------
    */

    public function changes(
        Request $request
    ): JsonResponse {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,

            'data' => [
                'has_unpublished_changes' =>
                    $this->assignments->hasUnpublishedChanges(
                        $store->id,
                        $request->user()
                    ),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Available Template Upgrade
    |--------------------------------------------------------------------------
    */

    public function availableUpgrade(
        Request $request
    ): JsonResponse {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,

            'data' => $this->assignments->getAvailableUpgrade(
                $store->id,
                $request->user()
            ),
        ]);
    }
}