<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Models\WebsiteTemplate;
use App\Services\AuditService;
use App\Services\WebsiteTemplateCatalogueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TemplateRegistrationController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateCatalogueService $catalogue,
        private readonly AuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Register Official IVISION Templates
    |--------------------------------------------------------------------------
    */

    public function register(Request $request): JsonResponse
    {
        Gate::authorize('website_templates.create');

        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $administrator = $request->user();

        $definitions =
            $this->catalogue->getOfficialTemplateDefinitions();

        $result = DB::transaction(function () use (
            $administrator,
            $definitions
        ) {
            $created = [];
            $existing = [];

            foreach ($definitions as $definition) {

                $attributes = Arr::only(
                    $definition,
                    [
                        'name',
                        'category',
                        'short_description',
                        'preview_image',
                        'thumbnail_image',
                        'sort_order',
                    ]
                );

                $template = WebsiteTemplate::query()
                    ->firstOrCreate(
                        [
                            'slug' => $definition['slug'],
                        ],
                        array_merge(
                            $attributes,
                            [
                                'status' =>
                                    WebsiteTemplate::STATUS_DRAFT,

                                'is_active' => false,
                                'is_public' => false,
                                'is_featured' => false,
                                'is_default' => false,

                                'created_by' =>
                                    $administrator->id,

                                'updated_by' =>
                                    $administrator->id,
                            ]
                        )
                    );

                if (!$template->wasRecentlyCreated) {

                    $existing[] = [
                        'id' => $template->id,
                        'name' => $template->name,
                        'slug' => $template->slug,
                    ];

                    continue;
                }

                $this->audit->record(
                    action: 'website_templates.registered',
                    userId: $administrator->id,
                    entityType: 'website_template',
                    entityId: $template->id,
                    metadata: [
                        'slug' => $template->slug,
                        'status' => $template->status,
                    ]
                );

                $created[] = [
                    'id' => $template->id,
                    'name' => $template->name,
                    'slug' => $template->slug,
                ];
            }

            return [
                'created' => $created,
                'existing' => $existing,
                'created_count' => count($created),
                'existing_count' => count($existing),
            ];

        }, 3);

        return response()->json([
            'success' => true,

            'message' =>
                'Official template registration completed.',

            'data' => $result,

            'publication_enabled' => false,
        ]);
    }
}