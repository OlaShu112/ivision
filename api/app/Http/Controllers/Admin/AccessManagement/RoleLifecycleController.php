<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\UpdateRoleRequest;
use App\Http\Requests\AccessManagement\DuplicateRoleRequest;
use App\Http\Requests\AccessManagement\ChangeRoleStatusRequest;
use App\Http\Requests\AccessManagement\UpdateRolePermissionsRequest;

use App\Models\PlatformRole;

use App\Services\AccessManagement\RoleLifecycleService;
use App\Services\AccessManagement\RoleManagementService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoleLifecycleController extends Controller
{
    public function __construct(
        private readonly RoleLifecycleService $lifecycle,
        private readonly RoleManagementService $roles
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Update Role
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateRoleRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $updated = $this->lifecycle->update(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $updated,
            'Role updated successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Duplicate Role
    |--------------------------------------------------------------------------
    */

    public function duplicate(
        DuplicateRoleRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $duplicate = $this->lifecycle->duplicate(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $duplicate,
            'Role duplicated successfully.',
            201
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Role
    |--------------------------------------------------------------------------
    */

    public function activate(
        ChangeRoleStatusRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $updated = $this->lifecycle->activate(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $updated,
            'Role activated successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Role
    |--------------------------------------------------------------------------
    */

    public function deactivate(
        ChangeRoleStatusRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $updated = $this->lifecycle->deactivate(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $updated,
            'Role deactivated successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Archive Role
    |--------------------------------------------------------------------------
    */

    public function archive(
        ChangeRoleStatusRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $updated = $this->lifecycle->archive(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $updated,
            'Role archived successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Permissions
    |--------------------------------------------------------------------------
    */

    public function updatePermissions(
        UpdateRolePermissionsRequest $request,
        PlatformRole $role
    ): JsonResponse {

        $updated = $this->lifecycle->updatePermissions(
            $request->user(),
            $role,
            $request->validated()
        );

        return $this->respond(
            $updated,
            'Role permissions updated successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | View Assigned Users
    |--------------------------------------------------------------------------
    */

    public function users(
        Request $request,
        PlatformRole $role
    ): JsonResponse {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize('platform.access.roles.view');

        Gate::authorize('platform.access.users.view');

        abort_unless(
            $role->scope === PlatformRole::SCOPE_PLATFORM,
            404
        );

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

        $assignments = $role->assignments()
            ->with([
                'user:id,name,email',
                'role',
            ])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->paginate(
                $filters['per_page'] ?? 25
            );

        return response()->json([

            'data' => $assignments
                ->getCollection()
                ->map(function ($assignment) {

                    return [

                        'id' =>
                            $assignment->id,

                        'user_id' =>
                            $assignment->user_id,

                        'user' =>
                            $assignment->user?->only([
                                'id',
                                'name',
                                'email',
                            ]),

                        'assigned_by' =>
                            $assignment->assigned_by,

                        'assigned_at' =>
                            $assignment->assigned_at
                                ?->toIso8601String(),

                        'expires_at' =>
                            $assignment->expires_at
                                ?->toIso8601String(),

                        'revoked_at' =>
                            $assignment->revoked_at
                                ?->toIso8601String(),

                        'assignment_active' =>
                            $assignment->isActive(),

                    ];
                })
                ->values(),

            'meta' => [

                'current_page' =>
                    $assignments->currentPage(),

                'last_page' =>
                    $assignments->lastPage(),

                'per_page' =>
                    $assignments->perPage(),

                'total' =>
                    $assignments->total(),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Standard Role Response
    |--------------------------------------------------------------------------
    */

    private function respond(
        PlatformRole $role,
        string $message,
        int $status = 200
    ): JsonResponse {

        return response()->json([

            'message' => $message,

            'data' => $this->roles->describe($role),

        ], $status);
    }
}