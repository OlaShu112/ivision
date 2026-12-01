<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Services\WebsiteTemplateVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TemplateVersionController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateVersionService $versions
    ) {
    }

    public function index(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.view');

        $filters = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $versions = $this->versions->getVersions(
            $template,
            $request->user(),
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $versions->items(),
            'meta' => [
                'current_page' => $versions->currentPage(),
                'last_page' => $versions->lastPage(),
                'total' => $versions->total(),
            ],
        ]);
    }

    public function show(
        Request $request,
        int $template,
        int $version
    ): JsonResponse {

        Gate::authorize('website_templates.view');

        return response()->json([
            'success' => true,
            'data' => $this->versions->getVersionSnapshot(
                $template,
                $version,
                $request->user()
            ),
        ]);
    }

    public function statistics(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.view');

        return response()->json([
            'success' => true,
            'data' => $this->versions->getVersionStatistics(
                $template,
                $request->user()
            ),
        ]);
    }

    public function usage(
        Request $request,
        int $template,
        int $version
    ): JsonResponse {

        Gate::authorize('website_templates.view');

        return response()->json([
            'success' => true,
            'data' => $this->versions->getVersionUsage(
                $template,
                $version,
                $request->user()
            ),
        ]);
    }

    public function configuration(
        Request $request,
        int $template,
        int $version
    ): JsonResponse {

        Gate::authorize('website_templates.configuration.view');

        return response()->json([
            'success' => true,
            'data' => $this->versions->getVersionConfigurationReport(
                $template,
                $version,
                $request->user()
            ),
        ]);
    }

    public function readiness(
        Request $request,
        int $template,
        int $version
    ): JsonResponse {

        Gate::authorize('website_templates.versions.publish');

        return response()->json([
            'success' => true,
            'data' => $this->versions->getPublicationReadiness(
                $template,
                $version,
                $request->user()
            ),
        ]);
    }

    public function suggest(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.versions.manage');

        $data = $request->validate([
            'increment' => 'nullable|in:major,minor,patch',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'version' => $this->versions->suggestNextVersion(
                    $template,
                    $request->user(),
                    $data['increment'] ?? 'patch'
                ),
            ],
        ]);
    }

    public function duplicate(
        Request $request,
        int $template,
        int $version
    ): JsonResponse {

        Gate::authorize('website_templates.versions.manage');

        $data = $request->validate([
            'version' => 'nullable|string|max:30',
            'increment' => 'nullable|in:major,minor,patch',
        ]);

        $record = $this->versions->duplicateVersion(
            $template,
            $version,
            $request->user(),
            $data['version'] ?? null,
            $data['increment'] ?? 'patch'
        );

        return response()->json([
            'success' => true,
            'message' => 'Draft version created successfully.',
            'data' => $this->versions->getVersionSnapshot(
                $template,
                $record->id,
                $request->user()
            ),
        ], 201);
    }
}