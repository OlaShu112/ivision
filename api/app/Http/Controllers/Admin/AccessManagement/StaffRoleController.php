<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\AssignStaffRolesRequest;

use App\Services\AccessManagement\StaffManagementService;
use App\Services\AccessManagement\StaffRoleAssignmentService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StaffRoleController extends Controller
{
    public function __construct(
        private readonly StaffManagementService $staff,

        private readonly StaffRoleAssignmentService $roles
    ) {
    }

    public function index(
        int $user
    ): JsonResponse {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize(
            'platform.access.users.view'
        );

        Gate::authorize(
            'platform.access.roles.view'
        );

        $this->staff->find($user);

        return response()->json([
            'data' => $this->roles->describe($user),
        ]);
    }

    public function store(
        AssignStaffRolesRequest $request,
        int $user
    ): JsonResponse {

        return response()->json([
            'message' => 'Employee roles assigned successfully.',

            'data' => $this->roles->assign(
                $request->user(),
                $user,
                $request->validated()
            ),
        ]);
    }

    public function destroy(
        Request $request,
        int $user,
        int $role
    ): JsonResponse {

        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',

            'confirmed' => 'required|accepted',
        ]);

        return response()->json([
            'message' => 'Employee role revoked successfully.',

            'data' => $this->roles->revoke(
                $request->user(),
                $user,
                $role,
                trim($data['reason'])
            ),
        ]);
    }
}