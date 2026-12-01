<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Services\AccessManagement\PermissionRegistryService;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionRegistryService $registry
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Catalogue
    |--------------------------------------------------------------------------
    */

    public function index(): JsonResponse
    {
        abort_unless(
            config('access_management.enabled', false),
            403,
            'Access Management is currently disabled.'
        );

        Gate::authorize(
            'platform.access.permissions.view'
        );

        $this->registry
            ->validateConfiguration();

        return response()->json([

            'data' =>
                $this->registry->grouped(),

            'meta' => [

                ...$this->registry->statistics(),

                'scope' => 'platform',

                'staff_access_enabled' =>
                    (bool) config(
                        'access_management.staff_access_enabled',
                        false
                    ),

                'generated_at' =>
                    now()->toIso8601String(),

            ],

        ]);
    }
}