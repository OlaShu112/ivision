<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use Illuminate\Auth\Access\AuthorizationException;

class MarketplacePermissionService
{
    /*
    |--------------------------------------------------------------------------
    | Available Marketplace Permissions
    |--------------------------------------------------------------------------
    */

    public function available(): array
    {
        return array_keys(
            config('marketplace.permissions', [])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Check Marketplace Availability
    |--------------------------------------------------------------------------
    */

    public function enabled(): bool
    {
        return (bool) config(
            'marketplace.enabled',
            false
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
        if (!$this->enabled()) {
            return false;
        }

        if (!$user->exists) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | IVISION Role-Based Marketplace Access
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'staff') {
            if (!in_array($permission, $this->available(), true)) {
                return false;
            }

            return app(
                \App\Services\AccessManagement\PermissionResolverService::class
            )->has($user, $permission);
        }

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
    | Permission Compatibility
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
    | Check All Permissions
    |--------------------------------------------------------------------------
    */

    public function hasAll(
        User $user,
        array $permissions
    ): bool {
        if (empty($permissions)) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (
                !is_string($permission) ||
                !$this->hasPermission($user, $permission)
            ) {
                return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Any Permission
    |--------------------------------------------------------------------------
    */

    public function hasAny(
        User $user,
        array $permissions
    ): bool {
        foreach ($permissions as $permission) {
            if (
                is_string($permission) &&
                $this->hasPermission($user, $permission)
            ) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Effective Permissions
    |--------------------------------------------------------------------------
    */

    public function permissionsFor(User $user): array
    {
        if (!$this->enabled() || !$user->exists) {
            return [];
        }

        if ($user->role === 'staff') {
            $permissions = app(
                \App\Services\AccessManagement\PermissionResolverService::class
            )->rolePermissions($user);

            return array_values(
                array_intersect(
                    $permissions,
                    $this->available()
                )
            );
        }

        if (
            !$this->enabled() ||
            !$user->exists ||
            !$user->isAdmin()
        ) {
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
            ->unique()
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Marketplace Operation
    |--------------------------------------------------------------------------
    */

    public function authorize(
        User $user,
        string $permission
    ): void {
        if (!$this->hasPermission($user, $permission)) {
            throw new AuthorizationException(
                'You do not have permission to perform this marketplace operation.'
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

            'marketplace_enabled' => $this->enabled(),

            'available_permissions' => count($available),

            'granted_permissions' => count($granted),

            'permissions' => $granted,

            'missing_permissions' => array_values(
                array_diff($available, $granted)
            ),

            'has_full_access' =>
                $this->enabled()
                && $user->isAdmin()
                && !empty($available)
                && count($available) === count($granted),
        ];
    }
}
