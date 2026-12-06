<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformRole;
use App\Models\PlatformUserRole;
use App\Models\PlatformRolePermission;

class PermissionResolverService
{
    public function __construct(
        private readonly PermissionRegistryService $registry
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Active Staff Profile
    |--------------------------------------------------------------------------
    */

    public function activeStaffProfile(
        User $user
    ): ?PlatformStaffProfile {

        if ($user->role !== 'staff') {

            return null;
        }

        return PlatformStaffProfile::query()
            ->where('user_id', $user->id)
            ->where(
                'status',
                PlatformStaffProfile::STATUS_ACTIVE
            )
            ->whereNull('archived_at')
            ->whereNull('suspended_at')
            ->where(function ($query) {

                $query
                    ->whereNull('start_date')
                    ->orWhereDate(
                        'start_date',
                        '<=',
                        today()
                    );
            })
            ->where(function ($query) {

                $query
                    ->whereNull('end_date')
                    ->orWhereDate(
                        'end_date',
                        '>=',
                        today()
                    );
            })
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Active Roles
    |--------------------------------------------------------------------------
    */

    public function activeRoles(
        User $user
    ): array {

        if (!$this->activeStaffProfile($user)) {

            return [];
        }

        return PlatformUserRole::query()
            ->active()
            ->where('user_id', $user->id)
            ->whereHas('role', function ($query) {

                $query
                    ->where(
                        'scope',
                        PlatformRole::SCOPE_PLATFORM
                    )
                    ->where('is_system', false)
                    ->where('is_protected', false);
            })
            ->with('role')
            ->get()
            ->map(function (
                PlatformUserRole $assignment
            ) {

                return [

                    'id' =>
                        $assignment->role->id,

                    'name' =>
                        $assignment->role->name,

                    'slug' =>
                        $assignment->role->slug,

                    'scope' =>
                        $assignment->role->scope,

                    'assigned_at' =>
                        $assignment->assigned_at
                            ?->toIso8601String(),

                    'expires_at' =>
                        $assignment->expires_at
                            ?->toIso8601String(),

                ];
            })
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Effective Role Permissions
    |--------------------------------------------------------------------------
    */

    public function rolePermissions(
        User $user
    ): array {

        if (!config(
            'access_management.enabled',
            false
        )) {

            return [];
        }

        if (!config(
            'access_management.staff_access_enabled',
            false
        )) {

            return [];
        }

        if (!$this->activeStaffProfile($user)) {

            return [];
        }

        $roleIds = collect(
            $this->activeRoles($user)
        )->pluck('id');

        if ($roleIds->isEmpty()) {

            return [];
        }

        return PlatformRolePermission::query()
            ->whereIn('role_id', $roleIds)
            ->pluck('permission')
            ->unique()
            ->filter(
                fn (string $permission) =>
                    $this->registry->exists($permission)
                    && $this->registry->isAssignable($permission)
                    && $this->registry->isVerified($permission)
            )
            ->sort()
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Check Individual Permission
    |--------------------------------------------------------------------------
    */

    public function has(
        User $user,
        string $permission
    ): bool {

        if (!$this->registry->exists($permission)) {

            return false;
        }

        return in_array(
            $permission,
            $this->rolePermissions($user),
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Check All Required Permissions
    |--------------------------------------------------------------------------
    */

    public function hasAll(
        User $user,
        array $permissions
    ): bool {

        if ($permissions === []) {

            return false;
        }

        $effective = $this->rolePermissions($user);

        foreach ($permissions as $permission) {

            if (!in_array(
                $permission,
                $effective,
                true
            )) {

                return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Any Required Permission
    |--------------------------------------------------------------------------
    */

    public function hasAny(
        User $user,
        array $permissions
    ): bool {

        if ($permissions === []) {

            return false;
        }

        return array_intersect(
            $permissions,
            $this->rolePermissions($user)
        ) !== [];
    }

    /*
    |--------------------------------------------------------------------------
    | Access Summary
    |--------------------------------------------------------------------------
    */

    public function summary(
        User $user
    ): array {

        $profile = $this->activeStaffProfile($user);

        $permissions = $this->rolePermissions($user);

        return [

            'user_id' => $user->id,

            'staff_profile_id' =>
                $profile?->id,

            'staff_active' =>
                $profile !== null,

            'staff_access_enabled' =>
                (bool) config(
                    'access_management.staff_access_enabled',
                    false
                ),

            'roles' =>
                $this->activeRoles($user),

            'permissions' =>
                $permissions,

            'permission_count' =>
                count($permissions),

        ];
    }
}