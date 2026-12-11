<?php

namespace App\Services\Domains;

use App\Models\User;
use App\Models\PlatformAdminPermission;

class DomainPermissionService
{
    public function available(): array
    {
        return config(
            'domain-permissions.permissions',
            []
        );
    }

    public function has(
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
            ->exists();
    }

    public function permissionsFor(User $user): array
    {
        if (!$user->isAdmin()) {
            return [];
        }

        return PlatformAdminPermission::query()
            ->forUser($user->id)
            ->active()
            ->pluck('permission')
            ->filter(
                fn ($permission) => in_array(
                    $permission,
                    $this->available(),
                    true
                )
            )
            ->unique()
            ->values()
            ->all();
    }

    public function authorise(
        User $user,
        string $permission
    ): void {
        abort_unless(
            $this->has($user, $permission),
            403,
            'You do not have the required domain permission.'
        );
    }
}
