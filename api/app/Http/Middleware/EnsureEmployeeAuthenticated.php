<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\PlatformStaffProfile;

use App\Services\AccessManagement\EmployeeSessionService;

use Closure;

use Illuminate\Http\Request;

use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeAuthenticated
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication Middleware
    |--------------------------------------------------------------------------
    */

    public function __construct(

        private readonly EmployeeSessionService $sessions

    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        /*
        |--------------------------------------------------------------------------
        | Employee Authentication Availability
        |--------------------------------------------------------------------------
        */

        abort_unless(

            config('access_management.enabled', false)

            && config('access_management.staff_access_enabled', false)

            && config('employee_security.enabled', false),

            403,

            'Employee platform access is currently unavailable.'

        );

        /*
        |--------------------------------------------------------------------------
        | Validate Authenticated User
        |--------------------------------------------------------------------------
        */

        $user = $request->user();

        abort_unless(

            $user instanceof User,

            401,

            'Employee authentication is required.'

        );

        abort_unless(

            $user->role === 'staff',

            403,

            'This endpoint is restricted to employees.'

        );

        /*
        |--------------------------------------------------------------------------
        | Validate Employee Session
        |--------------------------------------------------------------------------
        */

        $session = $this->sessions->validateCurrentSession(
            $user
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Employee Profile
        |--------------------------------------------------------------------------
        */

        $staff = PlatformStaffProfile::query()

            ->where(
                'user_id',
                $user->id
            )

            ->where(
                'status',
                PlatformStaffProfile::STATUS_ACTIVE
            )

            ->whereNull('suspended_at')

            ->whereNull('archived_at')

            ->first();

        abort_unless(

            $staff && $staff->isActive(),

            403,

            'Your employee account is not active.'

        );

        /*
        |--------------------------------------------------------------------------
        | Attach Trusted Employee Context
        |--------------------------------------------------------------------------
        */

        $request->attributes->set(

            'employee_session',

            $session

        );

        $request->attributes->set(

            'employee_profile',

            $staff

        );

        /*
        |--------------------------------------------------------------------------
        | Continue Protected Request
        |--------------------------------------------------------------------------
        */

        $response = $next(
            $request
        );

        $response->headers->set(

            'Cache-Control',

            'no-store, no-cache, must-revalidate, private'

        );

        $response->headers->set(

            'Referrer-Policy',

            'no-referrer'

        );

        return $response;
    }
}