<?php

namespace App\Http\Controllers\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Services\WebsiteTemplateCatalogueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateCatalogueController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateCatalogueService $catalogue
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Public Website Template Catalogue
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:100',
            'business_type' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        $templates = $this->catalogue->getPublicCatalogue(
            $filters,
            'gbp',
            false
        );

        return response()->json([
            'success' => true,
            'data' => $templates->items(),
            'meta' => [
                'current_page' => $templates->currentPage(),
                'last_page' => $templates->lastPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Website Template
    |--------------------------------------------------------------------------
    */

    public function show(string $slug): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->catalogue->getPublicTemplateDetails(
                $slug,
                'gbp',
                false
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Featured Templates
    |--------------------------------------------------------------------------
    */

    public function featured(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->catalogue->getFeaturedTemplates(
                'gbp',
                false,
                5
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Categories
    |--------------------------------------------------------------------------
    */

    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->catalogue->getPublicCategories(),
        ]);
    }
}