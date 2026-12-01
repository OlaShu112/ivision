<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Services\WebsiteTemplateCatalogueService;
use App\Services\WebsiteTemplatePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TemplateAdminController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateCatalogueService $catalogue
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Template Catalogue
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::VIEW
        );

        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
            'status' => 'nullable|in:draft,published,archived',
            'is_active' => 'nullable|boolean',
            'is_public' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        $templates = $this->catalogue
            ->getAdministrativeCatalogue($filters);

        return response()->json([
            'success' => true,

            'data' => $templates->items(),

            'meta' => [
                'current_page' =>
                    $templates->currentPage(),

                'last_page' =>
                    $templates->lastPage(),

                'per_page' =>
                    $templates->perPage(),

                'total' =>
                    $templates->total(),

                'from' =>
                    $templates->firstItem(),

                'to' =>
                    $templates->lastItem(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Template Details
    |--------------------------------------------------------------------------
    */

    public function show(int $template): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->catalogue
                ->getAdministrativeTemplate($template),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Dashboard Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->catalogue
                ->getCatalogueStatistics(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Official IVISION Template Definitions
    |--------------------------------------------------------------------------
    */

    public function definitions(): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->catalogue
                ->getOfficialTemplateDefinitions(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Official Template Registration Status
    |--------------------------------------------------------------------------
    */

    public function registrationStatus(): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->catalogue
                ->getOfficialTemplateRegistrationStatus(),
        ]);
    }
}