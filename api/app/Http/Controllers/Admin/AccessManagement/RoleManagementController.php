<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\CreateRoleRequest;

use App\Models\PlatformRole;

use App\Services\AccessManagement\RoleManagementService;
use App\Services\AccessManagement\RoleHistoryService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RoleManagementController extends Controller
{
    public function __construct(
        private readonly RoleManagementService $roles,

        private readonly RoleHistoryService $history
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | List Roles
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {

        $this->ensureEnabled();

        Gate::authorize(
            'platform.access.roles.view'
        );

        $filters = $request->validate([

            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'status' => [
                'nullable',
                Rule::in(
                    PlatformRole::STATUSES
                ),
            ],

            'type' => [
                'nullable',
                Rule::in([
                    'system',
                    'custom',
                ]),
            ],

            'department_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

        ]);

        $query = PlatformRole::query()
            ->with('department')
            ->where(
                'scope',
                PlatformRole::SCOPE_PLATFORM
            );

        if (!empty($filters['search'])) {

            $search = trim(
                $filters['search']
            );

            $query->where(function ($query) use ($search) {

                $query
                    ->where(
                        'name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'description',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['status'])) {

            $query->where(
                'status',
                $filters['status']
            );
        }

        if (!empty($filters['type'])) {

            $query->where(
                'is_system',
                $filters['type'] === 'system'
            );
        }

        if (!empty($filters['department_id'])) {

            $query->where(
                'department_id',
                $filters['department_id']
            );
        }

        $roles = $query
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(
                $filters['per_page'] ?? 25
            );

        return response()->json([

            'data' => $roles
                ->getCollection()
                ->map(
                    fn (PlatformRole $role) =>
                        $this->roles->describe($role)
                )
                ->values(),

            'meta' => [

                'current_page' =>
                    $roles->currentPage(),

                'last_page' =>
                    $roles->lastPage(),

                'per_page' =>
                    $roles->perPage(),

                'total' =>
                    $roles->total(),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | View Role
    |--------------------------------------------------------------------------
    */

    public function show(
        PlatformRole $role
    ): JsonResponse {

        $this->ensureEnabled();

        Gate::authorize(
            'platform.access.roles.view'
        );

        $this->ensurePlatformRole($role);

        return response()->json([

            'data' =>
                $this->roles->describe($role),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Role
    |--------------------------------------------------------------------------
    */

    public function store(
        CreateRoleRequest $request
    ): JsonResponse {

        $this->ensureEnabled();

        $role = $this->roles->create(

            $request->user(),

            $request->validated()

        );

        return response()->json([

            'message' =>
                'Role created successfully.',

            'data' =>
                $this->roles->describe($role),

        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | View Role Permissions
    |--------------------------------------------------------------------------
    */

    public function permissions(
        PlatformRole $role
    ): JsonResponse {

        $this->ensureEnabled();

        Gate::authorize(
            'platform.access.roles.view'
        );

        $this->ensurePlatformRole($role);

        return response()->json([

            'data' => [

                'role_id' =>
                    $role->id,

                'role_name' =>
                    $role->name,

                'version' =>
                    $role->version,

                'permissions' =>
                    $role->permissions()
                        ->orderBy('permission')
                        ->pluck('permission')
                        ->values(),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Role Impact
    |--------------------------------------------------------------------------
    */

    public function impact(
        PlatformRole $role
    ): JsonResponse {

        $this->ensureEnabled();

        Gate::authorize(
            'platform.access.roles.view-impact'
        );

        $this->ensurePlatformRole($role);

        return response()->json([

            'data' => [

                'role_id' =>
                    $role->id,

                'role_name' =>
                    $role->name,

                'version' =>
                    $role->version,

                'affected_users' =>
                    $this->history->affectedUsers($role),

                'permission_count' =>
                    $role->permissions()->count(),

                'is_protected' =>
                    $role->isProtected(),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Role History
    |--------------------------------------------------------------------------
    */

    public function history(
        Request $request,
        PlatformRole $role
    ): JsonResponse {

        $this->ensureEnabled();

        Gate::authorize(
            'platform.access.roles.view-history'
        );

        $this->ensurePlatformRole($role);

        $filters = $request->validate([

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

        ]);

        $history = $role->history()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                $filters['per_page'] ?? 25
            );

        return response()->json([

            'data' => $history->items(),

            'meta' => [

                'current_page' =>
                    $history->currentPage(),

                'last_page' =>
                    $history->lastPage(),

                'per_page' =>
                    $history->perPage(),

                'total' =>
                    $history->total(),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Module Protection
    |--------------------------------------------------------------------------
    */

    private function ensureEnabled(): void
    {
        abort_unless(

            config(
                'access_management.enabled',
                false
            ),

            403,

            'Access Management is currently disabled.'

        );
    }

    private function ensurePlatformRole(
        PlatformRole $role
    ): void {

        abort_unless(

            $role->scope ===
                PlatformRole::SCOPE_PLATFORM,

            404

        );
    }
}