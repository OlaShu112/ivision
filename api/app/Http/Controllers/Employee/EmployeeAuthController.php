<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\EmployeeLoginRequest;

use App\Services\AccessManagement\EmployeeAuthenticationService;
use App\Services\AccessManagement\EmployeeSessionService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeAuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication Controller
    |--------------------------------------------------------------------------
    */

    public function __construct(

        private readonly EmployeeAuthenticationService $authentication,

        private readonly EmployeeSessionService $sessions

    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Secure Authentication Response
    |--------------------------------------------------------------------------
    */

    private function secureResponse(
        array $data,
        int $status = 200
    ): JsonResponse {

        return response()

            ->json([

                'data' => $data,

            ], $status)

            ->withHeaders([

                'Cache-Control' =>
                    'no-store, no-cache, must-revalidate, private',

                'Pragma' => 'no-cache',

                'Expires' => '0',

                'Referrer-Policy' => 'no-referrer',

                'X-Content-Type-Options' => 'nosniff',

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Login
    |--------------------------------------------------------------------------
    */

    public function login(
        EmployeeLoginRequest $request
    ): JsonResponse {

        $validated = $request->validated();

        $result = $this->authentication->authenticate(

            $validated['email'],

            $validated['password'],

            $request->ip(),

            $request->userAgent()

        );

        return $this->secureResponse(
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Current Authenticated Employee
    |--------------------------------------------------------------------------
    */

    public function me(
        Request $request
    ): JsonResponse {

        $user = $request->user();

        $session = $request->attributes->get(
            'employee_session'
        );

        $staff = $request->attributes->get(
            'employee_profile'
        );

        abort_unless(
            $user && $session && $staff,
            401,
            'A valid employee session is required.'
        );

        $staff->loadMissing([
            'department:id,name,code',
        ]);

        return $this->secureResponse([

            'authenticated' => true,

            'mfa_verified' => true,

            'employee' => [

                'id' => $user->id,

                'name' => $user->name,

                'email' => $user->email,

                'role' => $user->role,

                'first_name' => $staff->first_name,

                'last_name' => $staff->last_name,

                'employee_reference' =>
                    $staff->employee_reference,

                'job_title' =>
                    $staff->job_title,

                'department_id' =>
                    $staff->department_id,

                'department' =>
                    $staff->department,

                'employment_type' =>
                    $staff->employment_type,

                'status' =>
                    $staff->status,

            ],

            'session' => [

                'id' =>
                    $session->session_uuid,

                'authenticated_at' =>
                    $session->authenticated_at,

                'last_activity_at' =>
                    $session->last_activity_at,

                'expires_at' =>
                    $session->expires_at,

                'authentication_method' =>
                    $session->authentication_method,

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Logout
    |--------------------------------------------------------------------------
    */

    public function logout(
        Request $request
    ): JsonResponse {

        abort_unless(
            $request->user(),
            401
        );

        $this->sessions->logout(
            $request->user()
        );

        return $this->secureResponse([

            'authenticated' => false,

            'message' =>
                'You have been signed out successfully.',

        ]);
    }
}