<?php

namespace App\Services\Currency;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use Illuminate\Auth\Access\AuthorizationException;

class InternationalPermissionService
{
    /*
    |--------------------------------------------------------------------------
    | Available Permissions
    |--------------------------------------------------------------------------
    */

    public function available(): array
    {
        return array_keys(
            config('international.permissions', [])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Check Administrator Permission
    |--------------------------------------------------------------------------
    */

    public function hasPermission(
        User $user,
        string $permission
    ): bool {
        if (!$user->isAdmin()) {
            return false;
        }

        if (!in_array(
            $permission,
            $this->available(),
            true
        )) {
            return false;
        }

        return PlatformAdminPermission::query()
            ->forUser($user->id)
            ->active()
            ->where('permission', $permission)
            ->where('granted_at', '<=', now())
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Compatibility With Existing Permission Services
    |--------------------------------------------------------------------------
    */

    public function has(
        User $user,
        string $permission
    ): bool {
        return $this->hasPermission(
            $user,
            $permission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Check Multiple Permissions
    |--------------------------------------------------------------------------
    */

    public function hasAll(
        User $user,
        array $permissions
    ): bool {
        if (!$user->isAdmin()) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (!$this->hasPermission(
                $user,
                $permission
            )) {
                return false;
            }
        }

        return true;
    }

    public function hasAny(
        User $user,
        array $permissions
    ): bool {
        foreach ($permissions as $permission) {
            if ($this->hasPermission(
                $user,
                $permission
            )) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Administrator Permissions
    |--------------------------------------------------------------------------
    */

    public function permissionsFor(
        User $user
    ): array {
        if (!$user->isAdmin()) {
            return [];
        }

        return PlatformAdminPermission::query()
            ->forUser($user->id)
            ->active()
            ->where('granted_at', '<=', now())
            ->whereIn(
                'permission',
                $this->available()
            )
            ->orderBy('permission')
            ->pluck('permission')
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Operation
    |--------------------------------------------------------------------------
    */

    public function authorize(
        User $user,
        string $permission
    ): void {
        if (!$this->hasPermission(
            $user,
            $permission
        )) {
            throw new AuthorizationException(
                'You do not have permission to perform this international management operation.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Summary
    |--------------------------------------------------------------------------
    */

    public function summary(User $user): array
    {
        $available = $this->available();

        $granted = $this->permissionsFor($user);

        return [
            'administrator_id' => $user->id,

            'available_permissions' =>
                count($available),

            'granted_permissions' =>
                count($granted),

            'permissions' => $granted,

            'missing_permissions' => array_values(
                array_diff($available, $granted)
            ),

            'has_full_access' =>
                $user->isAdmin()
                && !empty($available)
                && count($available) === count($granted),
        ];
    }
}