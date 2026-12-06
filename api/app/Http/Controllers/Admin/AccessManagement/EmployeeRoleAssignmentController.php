<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\AssignEmployeeRolesRequest;
use App\Http\Requests\AccessManagement\RevokeEmployeeRoleRequest;

use App\Services\AccessManagement\EmployeeRoleAssignmentService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeRoleAssignmentController extends Controller
{
    public function __construct(
        private readonly EmployeeRoleAssignmentService $assignments
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Secure Response
    |--------------------------------------------------------------------------
    */

    private function respond(
        array $data,
        int $status = 200
    ): JsonResponse {

        return response()

            ->json($data, $status)

            ->withHeaders([

                'Cache-Control' =>
                    'no-store, no-cache, private, max-age=0',

                'Pragma' => 'no-cache',

                'Referrer-Policy' => 'no-referrer',

                'X-Content-Type-Options' => 'nosniff',

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Role Assignments
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
        int $userId
    ): JsonResponse {

        return $this->respond([

            'data' => $this->assignments->index(

                $request->user(),

                $userId

            ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Available Roles
    |--------------------------------------------------------------------------
    */

    public function available(
        Request $request,
        int $userId
    ): JsonResponse {

        return $this->respond([

            'data' => $this->assignments->availableRoles(

                $request->user(),

                $userId

            ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Assign Roles
    |--------------------------------------------------------------------------
    */

    public function store(
        AssignEmployeeRolesRequest $request,
        int $userId
    ): JsonResponse {

        return $this->respond([

            'message' =>
                'Employee roles assigned successfully.',

            'data' => $this->assignments->assign(

                $request->user(),

                $userId,

                $request->validated()

            ),

        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Role Assignment
    |--------------------------------------------------------------------------
    */

    public function revoke(
        RevokeEmployeeRoleRequest $request,
        int $userId,
        int $assignmentId
    ): JsonResponse {

        return $this->respond([

            'message' =>
                'Employee role assignment revoked successfully.',

            'data' => $this->assignments->revoke(

                $request->user(),

                $userId,

                $assignmentId,

                $request->validated('reason')

            ),

        ]);
    }
}