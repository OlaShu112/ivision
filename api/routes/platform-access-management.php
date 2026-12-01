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
| Employee Role Assignments
|--------------------------------------------------------------------------
*/

Route::get(
    '/users/{user}/roles',
    [StaffRoleController::class, 'index']
)->whereNumber('user')
    ->name('users.roles.index');

Route::post(
    '/users/{user}/roles',
    [StaffRoleController::class, 'store']
)->whereNumber('user')
    ->middleware('throttle:20,1')
    ->name('users.roles.store');

Route::delete(
    '/users/{user}/roles/{role}',
    [StaffRoleController::class, 'destroy']
)->whereNumber('user')
    ->whereNumber('role')
    ->middleware('throttle:20,1')
    ->name('users.roles.destroy');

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
    });