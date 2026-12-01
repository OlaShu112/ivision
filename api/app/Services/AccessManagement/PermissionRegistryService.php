<?php

namespace App\Services\AccessManagement;

use Illuminate\Support\Collection;
use LogicException;

class PermissionRegistryService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Central Permission Registry
    |--------------------------------------------------------------------------
    */

    public function all(): Collection
    {
        $catalogue = config(
            'platform_permissions',
            []
        );

        $permissions = collect();

        foreach ($catalogue as $group => $entries) {

            foreach ($entries as $key => $label) {

                if ($permissions->has($key)) {
                    throw new LogicException(
                        "Duplicate platform permission: {$key}"
                    );
                }

                $permissions->put(
                    $key,
                    [
                        'key' => $key,

                        'label' => $label,

                        'group' => $group,

                        'verified' =>
                            $this->isVerified($key),

                        'protected' =>
                            $this->isProtected($key),

                        'sensitive' =>
                            $this->isSensitive($key),

                        'assignable' =>
                            $this->isAssignable($key),

                        'description' =>
                            $this->description($key),
                    ]
                );
            }
        }

        return $permissions;
    }

    /*
    |--------------------------------------------------------------------------
    | Registered Permission Keys
    |--------------------------------------------------------------------------
    */

    public function keys(): array
    {
        return $this->all()
            ->keys()
            ->values()
            ->all();
    }

    public function exists(
        string $permission
    ): bool {
        return $this->all()
            ->has($permission);
    }

    public function find(
        string $permission
    ): ?array {
        return $this->all()
            ->get($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Enforcement Status
    |--------------------------------------------------------------------------
    */

    public function isVerified(
        string $permission
    ): bool {
        return in_array(
            $permission,
            config(
                'platform_permission_enforcement.verified',
                []
            ),
            true
        );
    }

    public function isProtected(
        string $permission
    ): bool {
        return in_array(
            $permission,
            config(
                'platform_permission_enforcement.protected',
                []
            ),
            true
        );
    }

    public function isSensitive(
        string $permission
    ): bool {
        return in_array(
            $permission,
            config(
                'platform_permission_enforcement.sensitive',
                []
            ),
            true
        );
    }

    public function isAssignable(
        string $permission
    ): bool {
        return $this->isVerified($permission)
            && !$this->isProtected($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Descriptions
    |--------------------------------------------------------------------------
    */

    public function description(
        string $permission
    ): ?string {
        if ($this->isProtected($permission)) {

            return 'Restricted to protected administrative workflows.';
        }

        if (!$this->isVerified($permission)) {

            return 'Awaiting backend integration and security verification.';
        }

        if ($this->isSensitive($permission)) {

            return 'Sensitive administrative operation.';
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Assignable Permissions
    |--------------------------------------------------------------------------
    */

    public function assignable(): Collection
    {
        return $this->all()
            ->filter(
                fn (array $permission) =>
                    $permission['assignable'] === true
            );
    }

    public function assignableKeys(): array
    {
        return $this->assignable()
            ->keys()
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Grouped Permission Catalogue
    |--------------------------------------------------------------------------
    */

    public function grouped(): array
    {
        $groups = config(
            'access_management.permission_groups',
            []
        );

        $permissions = $this->all();

        return collect($groups)
            ->map(function (
                array $group,
                string $key
            ) use ($permissions) {

                $entries = $permissions
                    ->where('group', $key)
                    ->values();

                return [

                    'key' => $key,

                    'label' => $group['label'],

                    'sort_order' =>
                        $group['sort_order'] ?? 100,

                    'total' =>
                        $entries->count(),

                    'assignable_count' =>
                        $entries
                            ->where('assignable', true)
                            ->count(),

                    'permissions' =>
                        $entries->all(),

                ];
            })
            ->sortBy('sort_order')
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Registry Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): array
    {
        $permissions = $this->all();

        return [

            'total_groups' =>
                count($this->grouped()),

            'total_permissions' =>
                $permissions->count(),

            'verified_permissions' =>
                $permissions
                    ->where('verified', true)
                    ->count(),

            'assignable_permissions' =>
                $permissions
                    ->where('assignable', true)
                    ->count(),

            'protected_permissions' =>
                $permissions
                    ->where('protected', true)
                    ->count(),

            'sensitive_permissions' =>
                $permissions
                    ->where('sensitive', true)
                    ->count(),

            'pending_permissions' =>
                $permissions
                    ->where('verified', false)
                    ->count(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Registry Configuration
    |--------------------------------------------------------------------------
    */

    public function validateConfiguration(): void
    {
        $permissions = $this->all();

        $groups = config(
            'access_management.permission_groups',
            []
        );

        foreach ($permissions as $key => $permission) {

            if (!array_key_exists(
                $permission['group'],
                $groups
            )) {
                throw new LogicException(
                    "Unknown permission group for {$key}."
                );
            }

            if (!preg_match(
                '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/',
                $key
            )) {
                throw new LogicException(
                    "Invalid permission identifier: {$key}"
                );
            }
        }

        foreach ([
            'verified',
            'protected',
            'sensitive',
        ] as $type) {

            foreach (
                config(
                    "platform_permission_enforcement.{$type}",
                    []
                ) as $key
            ) {

                if (!$permissions->has($key)) {

                    throw new LogicException(
                        "Unknown {$type} permission: {$key}"
                    );
                }
            }
        }
    }
}