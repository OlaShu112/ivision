<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AccessManagement\PermissionController;

use App\Http\Controllers\Admin\AccessManagement\RoleManagementController;

use App\Http\Controllers\Admin\AccessManagement\RoleLifecycleController;

use App\Http\Controllers\Admin\AccessManagement\DepartmentController;

use App\Http\Controllers\Admin\AccessManagement\StaffController;

use App\Http\Controllers\Admin\AccessManagement\StaffRoleController;

use App\Http\Controllers\Admin\AccessManagement\AccessOverviewController;

use App\Http\Controllers\Admin\AccessManagement\InvitationController;

use App\Http\Controllers\Admin\AccessManagement\SessionController;

use App\Http\Controllers\Admin\AccessManagement\EmployeeRoleAssignmentController;

use App\Http\Controllers\Admin\AccessManagement\AccessAuditController;

use App\Http\Controllers\Admin\AccessManagement\AccessReviewController;

/*
|--------------------------------------------------------------------------
| IVISION Access Management
|--------------------------------------------------------------------------
|
| Existing administrator authentication remains unchanged.
|
| These routes must not be exposed to restricted employees until
| the platform access authorisation infrastructure is verified.
|
*/

Route::prefix('admin/access')

    ->name('admin.access.')

    ->middleware([
        'auth:sanctum',
        'admin',
        'throttle:60,1',

     ])

    ->group(function () {

/*
|--------------------------------------------------------------------------
| IVISION Access Reviews
|--------------------------------------------------------------------------
*/

Route::get(
    '/reviews',
    [AccessReviewController::class, 'index']
)->name('reviews.index');

Route::post(
    '/reviews',
    [AccessReviewController::class, 'store']
)
    ->middleware('throttle:20,1')
    ->name('reviews.store');

Route::get(
    '/reviews/{reviewId}',
    [AccessReviewController::class, 'show']
)
    ->whereNumber('reviewId')
    ->name('reviews.show');

Route::post(
    '/reviews/{reviewId}/start',
    [AccessReviewController::class, 'start']
)
    ->whereNumber('reviewId')
    ->middleware('throttle:20,1')
    ->name('reviews.start');

Route::post(
    '/reviews/{reviewId}/complete',
    [AccessReviewController::class, 'complete']
)
    ->whereNumber('reviewId')
    ->middleware('throttle:20,1')
    ->name('reviews.complete');

Route::post(
    '/reviews/{reviewId}/cancel',
    [AccessReviewController::class, 'cancel']
)
    ->whereNumber('reviewId')
    ->middleware('throttle:20,1')
    ->name('reviews.cancel');

        /*
        |--------------------------------------------------------------------------
        | Permission Registry
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/permissions',
            [PermissionController::class, 'index']
        )->name('permissions.index');

        /*
        |--------------------------------------------------------------------------
        | IVISION Access Overview
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/overview',
            [AccessOverviewController::class, 'index']
        )->name('overview');

        /*
        |--------------------------------------------------------------------------
        | IVISION Employee Invitations
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/invitations',
            [InvitationController::class, 'index']
        )->name('invitations.index');

        Route::post(
            '/invitations',
            [InvitationController::class, 'store']
        )
            ->middleware('throttle:20,1')
            ->name('invitations.store');

        Route::post(
            '/invitations/{invitation}/resend',
            [InvitationController::class, 'resend']
        )
            ->whereNumber('invitation')
            ->middleware('throttle:10,1')
            ->name('invitations.resend');

        Route::post(
            '/invitations/{invitation}/revoke',
            [InvitationController::class, 'revoke']
        )
            ->whereNumber('invitation')
            ->middleware('throttle:10,1')
            ->name('invitations.revoke');

        /*
        |--------------------------------------------------------------------------
        | Role Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/roles',
            [RoleManagementController::class, 'index']
        )->name('roles.index');

        Route::post(
            '/roles',
            [RoleManagementController::class, 'store']
        )
            ->middleware('throttle:20,1')
            ->name('roles.store');

        Route::get(
            '/roles/{role}',
            [RoleManagementController::class, 'show']
        )
            ->whereNumber('role')
            ->name('roles.show');

        /*
        |--------------------------------------------------------------------------
        | Role Permissions
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/roles/{role}/permissions',
            [
                RoleManagementController::class,
                'permissions',
            ]
        )
            ->whereNumber('role')
            ->name('roles.permissions');

        /*
        |--------------------------------------------------------------------------
        | Role Impact
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/roles/{role}/impact',
            [
                RoleManagementController::class,
                'impact',
            ]
        )
            ->whereNumber('role')
            ->name('roles.impact');

        /*
        |--------------------------------------------------------------------------
        | Role History
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/roles/{role}/history',
            [
                RoleManagementController::class,
                'history',
            ]
        )
            ->whereNumber('role')
            ->name('roles.history');

        /*
        |--------------------------------------------------------------------------
        | Update Role
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '/roles/{role}',
            [
                RoleLifecycleController::class,
                'update',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:20,1')
            ->name('roles.update');

        /*
        |--------------------------------------------------------------------------
        | Duplicate Role
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/roles/{role}/duplicate',
            [
                RoleLifecycleController::class,
                'duplicate',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:10,1')
            ->name('roles.duplicate');

        /*
        |--------------------------------------------------------------------------
        | Activate Role
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/roles/{role}/activate',
            [
                RoleLifecycleController::class,
                'activate',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:10,1')
            ->name('roles.activate');

        /*
        |--------------------------------------------------------------------------
        | Deactivate Role
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/roles/{role}/deactivate',
            [
                RoleLifecycleController::class,
                'deactivate',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:10,1')
            ->name('roles.deactivate');

        /*
        |--------------------------------------------------------------------------
        | Archive Role
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/roles/{role}/archive',
            [
                RoleLifecycleController::class,
                'archive',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:10,1')
            ->name('roles.archive');

        /*
        |--------------------------------------------------------------------------
        | Update Role Permissions
        |--------------------------------------------------------------------------
        */

        Route::put(
            '/roles/{role}/permissions',
            [
                RoleLifecycleController::class,
                'updatePermissions',
            ]
        )
            ->whereNumber('role')
            ->middleware('throttle:20,1')
            ->name('roles.permissions.update');

        /*
        |--------------------------------------------------------------------------
        | View Assigned Users
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/roles/{role}/users',
            [
                RoleLifecycleController::class,
                'users',
            ]
        )
            ->whereNumber('role')
            ->name('roles.users');

        /*
        |--------------------------------------------------------------------------
        | Department Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/departments',
            [DepartmentController::class, 'index']
        )->name('departments.index');

        Route::post(
            '/departments',
            [DepartmentController::class, 'store']
        )->middleware('throttle:20,1')
            ->name('departments.store');

        Route::get(
            '/departments/{department}',
            [DepartmentController::class, 'show']
        )->whereNumber('department')
            ->name('departments.show');

        Route::patch(
            '/departments/{department}',
            [DepartmentController::class, 'update']
        )->whereNumber('department')
            ->middleware('throttle:20,1')
            ->name('departments.update');

        Route::post(
            '/departments/{department}/archive',
            [DepartmentController::class, 'archive']
        )->whereNumber('department')
            ->middleware('throttle:10,1')
            ->name('departments.archive');

	/*
|--------------------------------------------------------------------------
| IVISION Administrative Access Audit Logs
|--------------------------------------------------------------------------
*/

Route::get(
    '/audit-logs',
    [AccessAuditController::class, 'index']
)
    ->name('audit-logs.index');

Route::get(
    '/audit-logs/{auditId}',
    [AccessAuditController::class, 'show']
)
    ->whereNumber('auditId')
    ->name('audit-logs.show');

        /*
        |--------------------------------------------------------------------------
        | IVISION Employee Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/users',
            [StaffController::class, 'index']
        )->name('users.index');

        Route::post(
            '/users',
            [StaffController::class, 'store']
        )->middleware('throttle:20,1')
            ->name('users.store');

        Route::get(
            '/users/{user}',
            [StaffController::class, 'show']
        )->whereNumber('user')
            ->name('users.show');

        Route::patch(
            '/users/{user}',
            [StaffController::class, 'update']
        )->whereNumber('user')
            ->middleware('throttle:20,1')
            ->name('users.update');

        Route::post(
            '/users/{user}/suspend',
            [StaffController::class, 'suspend']
        )->whereNumber('user')
            ->middleware('throttle:10,1')
            ->name('users.suspend');

        Route::post(
            '/users/{user}/archive',
            [StaffController::class, 'archive']
        )->whereNumber('user')
            ->middleware('throttle:10,1')
            ->name('users.archive');

        /*
        |--------------------------------------------------------------------------
        | IVISION Employee Role Assignments
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/users/{userId}/roles',
            [EmployeeRoleAssignmentController::class, 'index']
        )
            ->whereNumber('userId')
            ->name('users.roles.index');

        Route::get(
            '/users/{userId}/roles/available',
            [EmployeeRoleAssignmentController::class, 'available']
        )
            ->whereNumber('userId')
            ->name('users.roles.available');

        Route::post(
            '/users/{userId}/roles',
            [EmployeeRoleAssignmentController::class, 'store']
        )
            ->whereNumber('userId')
            ->middleware('throttle:20,1')
            ->name('users.roles.store');

        Route::delete(
            '/users/{userId}/roles/{assignmentId}',
            [EmployeeRoleAssignmentController::class, 'revoke']
        )
            ->whereNumber('userId')
            ->whereNumber('assignmentId')
            ->middleware('throttle:20,1')
            ->name('users.roles.revoke');

        /*
        |--------------------------------------------------------------------------
        | Employee Permissions and Activity
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/users/{user}/permissions',
            [StaffController::class, 'permissions']
        )->whereNumber('user')
            ->name('users.permissions');

        Route::get(
            '/users/{user}/activity',
            [StaffController::class, 'activity']
        )->whereNumber('user')
            ->name('users.activity');

        /*
        |--------------------------------------------------------------------------
        | IVISION Sessions Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/sessions',
            [SessionController::class, 'index']
        )->name('sessions.index');

        Route::get(
            '/sessions/statistics',
            [SessionController::class, 'statistics']
        )->name('sessions.statistics');

        Route::post(
            '/sessions/bulk-revoke',
            [SessionController::class, 'bulkRevoke']
        )->name('sessions.bulk-revoke');

        Route::get(
            '/sessions/{sessionId}',
            [SessionController::class, 'show']
        )
            ->whereNumber('sessionId')
            ->name('sessions.show');

        Route::delete(
            '/sessions/{sessionId}',
            [SessionController::class, 'revoke']
        )
            ->whereNumber('sessionId')
            ->name('sessions.revoke');

        Route::post(
            '/users/{userId}/revoke-sessions',
            [
                SessionController::class,
                'revokeEmployeeSessions',
            ]
        )
            ->whereNumber('userId')
            ->name('users.revoke-sessions');

    });