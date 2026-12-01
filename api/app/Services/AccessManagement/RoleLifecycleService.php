<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformRole;
use App\Models\PlatformDepartment;
use App\Models\PlatformRolePermission;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use LogicException;

class RoleLifecycleService
{
    public function __construct(
        private readonly RoleManagementService $roles,
        private readonly RoleHistoryService $history,
        private readonly PermissionRegistryService $registry,
        private readonly AccessManagementAuthorizationService $authorization
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Update Role Information
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        $this->authorize(
            $administrator,
            'platform.access.roles.update'
        );

        $validated = validator($data, [

            'name' => [
                'required', 'string', 'min:2', 'max:150',
            ],

            'description' => [
                'nullable', 'string', 'max:2000',
            ],

            'department_id' => [
                'nullable', 'integer', 'min:1',
            ],

            ...$this->changeRules(),

        ])->validate();

        $reason = $this->reason($validated['reason']);

        $name = trim($validated['name']);

        $this->validateName($name);

        return DB::transaction(function () use (
            $administrator,
            $role,
            $validated,
            $name,
            $reason
        ) {

            $this->authorize(
                $administrator,
                'platform.access.roles.update'
            );

            $lockedRole = $this->lockRole(
                $role,
                (int) $validated['version']
            );

            $before = $this->history->snapshot($lockedRole);

            $exists = PlatformRole::query()
                ->where('id', '!=', $lockedRole->id)
                ->where(function ($query) use ($name) {

                    $query->where('name', $name)
                        ->orWhere('slug', Str::slug($name));
                })
                ->exists();

            if ($exists) {

                throw ValidationException::withMessages([
                    'name' => [
                        'A role with this name already exists.',
                    ],
                ]);
            }

            $departmentId = array_key_exists(
                'department_id',
                $validated
            )
                ? $validated['department_id']
                : $lockedRole->department_id;

            $this->validateDepartment($departmentId);

            $lockedRole->name = $name;

            if (array_key_exists('description', $validated)) {
                $lockedRole->description =
                    $validated['description'];
            }

            $lockedRole->department_id = $departmentId;

            return $this->saveChange(
                $administrator,
                $lockedRole,
                'role.updated',
                $before,
                $reason
            );

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Duplicate Role
    |--------------------------------------------------------------------------
    */

    public function duplicate(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        $this->authorize(
            $administrator,
            'platform.access.roles.duplicate'
        );

        abort_unless(
            config(
                'access_management.roles.allow_role_duplication',
                false
            ),
            403,
            'Role duplication is disabled.'
        );

        $validated = validator($data, [

            'name' => [
                'required', 'string', 'min:2', 'max:150',
            ],

            ...$this->changeRules(),

        ])->validate();

        $name = trim($validated['name']);

        $this->validateName($name);

        $reason = $this->reason($validated['reason']);

        return DB::transaction(function () use (
            $administrator,
            $role,
            $validated,
            $name,
            $reason
        ) {

            $this->authorize(
                $administrator,
                'platform.access.roles.duplicate'
            );

            $source = $this->lockRole(
                $role,
                (int) $validated['version']
            );

            $permissions = $source->permissions()
                ->orderBy('permission')
                ->pluck('permission')
                ->all();

            $this->validatePermissions($permissions);

            $duplicate = $this->roles->create(
                $administrator,
                [
                    'name' => $name,

                    'description' =>
                        $source->description,

                    'department_id' =>
                        $source->department_id,

                    'scope' =>
                        PlatformRole::SCOPE_PLATFORM,

                    'status' =>
                        PlatformRole::STATUS_DRAFT,

                    'permissions' =>
                        $permissions,

                    'reason' =>
                        $reason,
                ]
            );

            $this->history->record(
                role: $duplicate,
                administrator: $administrator,
                action: 'role.duplicated',
                before: null,
                after: [
                    ...$this->history->snapshot($duplicate),
                    'source_role_id' => $source->id,
                    'source_role_version' => $source->version,
                ],
                reason: $reason,
                affectedUsers: 0
            );

            return $duplicate;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Role
    |--------------------------------------------------------------------------
    */

    public function activate(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        return $this->changeStatus(
            $administrator,
            $role,
            $data,
            PlatformRole::STATUS_ACTIVE,
            'platform.access.roles.activate',
            'role.activated'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Role
    |--------------------------------------------------------------------------
    */

    public function deactivate(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        return $this->changeStatus(
            $administrator,
            $role,
            $data,
            PlatformRole::STATUS_INACTIVE,
            'platform.access.roles.deactivate',
            'role.deactivated'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Archive Role
    |--------------------------------------------------------------------------
    */

    public function archive(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        return $this->changeStatus(
            $administrator,
            $role,
            $data,
            PlatformRole::STATUS_ARCHIVED,
            'platform.access.roles.archive',
            'role.archived'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Role Permissions
    |--------------------------------------------------------------------------
    */

    public function updatePermissions(
        User $administrator,
        PlatformRole $role,
        array $data
    ): PlatformRole {

        $this->authorize(
            $administrator,
            'platform.access.roles.update'
        );

        $validated = validator($data, [

            'permissions' => [
                'present', 'array', 'max:500',
            ],

            'permissions.*' => [
                'required', 'string', 'distinct',
            ],

            ...$this->changeRules(),

        ])->validate();

        $permissions = array_values(
            array_unique($validated['permissions'])
        );

        sort($permissions);

        $this->validatePermissions($permissions);

        $reason = $this->reason($validated['reason']);

        return DB::transaction(function () use (
            $administrator,
            $role,
            $validated,
            $permissions,
            $reason
        ) {

            $this->authorize(
                $administrator,
                'platform.access.roles.update'
            );

            $lockedRole = $this->lockRole(
                $role,
                (int) $validated['version']
            );

            $before = $this->history->snapshot($lockedRole);

            $existing = $lockedRole->permissions()
                ->orderBy('permission')
                ->pluck('permission')
                ->all();

            $added = array_values(
                array_diff($permissions, $existing)
            );

            $removed = array_values(
                array_diff($existing, $permissions)
            );

            if ($added !== []) {

                abort_unless(
                    $this->authorization->canAssignPermissions(
                        $administrator,
                        $added
                    ),
                    403,
                    'Permission assignment is not authorised.'
                );

                Gate::forUser($administrator)->authorize(
                    'platform.access.roles.assign-permissions',
                    [$added]
                );
            }

            if ($removed !== []) {

                $this->authorize(
                    $administrator,
                    'platform.access.roles.revoke-permissions'
                );
            }

            $this->validatePermissions($permissions);

            if ($added === [] && $removed === []) {

                return $lockedRole->load([
                    'department',
                    'permissions',
                ]);
            }

            if ($removed !== []) {

                $lockedRole->permissions()
                    ->whereIn('permission', $removed)
                    ->delete();
            }

            foreach ($added as $permission) {

                $record = new PlatformRolePermission();

                $record->role_id = $lockedRole->id;

                $record->permission = $permission;

                $record->granted_by = $administrator->id;

                $record->granted_at = now();

                if (!$record->save()) {

                    throw new LogicException(
                        'Unable to save role permission.'
                    );
                }
            }

            return $this->saveChange(
                $administrator,
                $lockedRole,
                'role.permissions.updated',
                $before,
                $reason
            );

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Controlled Role Status Transition
    |--------------------------------------------------------------------------
    */

    private function changeStatus(
        User $administrator,
        PlatformRole $role,
        array $data,
        string $target,
        string $ability,
        string $action
    ): PlatformRole {

        $this->authorize($administrator, $ability);

        $validated = validator(
            $data,
            $this->changeRules()
        )->validate();

        $reason = $this->reason($validated['reason']);

        return DB::transaction(function () use (
            $administrator,
            $role,
            $validated,
            $target,
            $ability,
            $action,
            $reason
        ) {

            $this->authorize($administrator, $ability);

            $lockedRole = $this->lockRole(
                $role,
                (int) $validated['version']
            );

            $allowed = match ($target) {

                PlatformRole::STATUS_ACTIVE => [
                    PlatformRole::STATUS_DRAFT,
                    PlatformRole::STATUS_INACTIVE,
                ],

                PlatformRole::STATUS_INACTIVE => [
                    PlatformRole::STATUS_ACTIVE,
                ],

                PlatformRole::STATUS_ARCHIVED => [
                    PlatformRole::STATUS_DRAFT,
                    PlatformRole::STATUS_INACTIVE,
                ],

                default => [],
            };

            if (!in_array(
                $lockedRole->status,
                $allowed,
                true
            )) {

                throw ValidationException::withMessages([
                    'status' => [
                        'The requested role status transition is not permitted.',
                    ],
                ]);
            }

            $before = $this->history->snapshot($lockedRole);

            if ($target === PlatformRole::STATUS_ACTIVE) {

                $permissions = $lockedRole->permissions()
                    ->pluck('permission')
                    ->all();

                $this->validatePermissions($permissions);

                if ($permissions === []) {

                    throw ValidationException::withMessages([
                        'permissions' => [
                            'Assign at least one verified permission before activating this role.',
                        ],
                    ]);
                }

                $this->validateDepartment(
                    $lockedRole->department_id
                );

                abort_unless(
                    $this->authorization->canAssignPermissions(
                        $administrator,
                        $permissions
                    ),
                    403,
                    'The role contains unauthorised permissions.'
                );

                Gate::forUser($administrator)->authorize(
                    'platform.access.roles.assign-permissions',
                    [$permissions]
                );

                $lockedRole->activated_at = now();
            }

            if ($target === PlatformRole::STATUS_ARCHIVED) {

                $lockedRole->archived_at = now();
            }

            $lockedRole->status = $target;

            return $this->saveChange(
                $administrator,
                $lockedRole,
                $action,
                $before,
                $reason
            );

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Lock and Protect Role
    |--------------------------------------------------------------------------
    */

    private function lockRole(
        PlatformRole $role,
        int $version
    ): PlatformRole {

        $lockedRole = PlatformRole::query()
            ->whereKey($role->id)
            ->where(
                'scope',
                PlatformRole::SCOPE_PLATFORM
            )
            ->lockForUpdate()
            ->firstOrFail();

        abort_if(
            $lockedRole->isProtected()
            || in_array(
                $lockedRole->slug,
                config(
                    'access_management.roles.protected_slugs',
                    []
                ),
                true
            ),
            403,
            'Protected system roles cannot be modified.'
        );

        abort_if(
            $lockedRole->isArchived(),
            409,
            'Archived roles cannot be modified.'
        );

        abort_if(
            $lockedRole->version !== $version,
            409,
            'This role has changed. Refresh the page and try again.'
        );

        return $lockedRole;
    }

    /*
    |--------------------------------------------------------------------------
    | Save Role Change and History
    |--------------------------------------------------------------------------
    */

    private function saveChange(
        User $administrator,
        PlatformRole $role,
        string $action,
        array $before,
        string $reason
    ): PlatformRole {

        if (DB::transactionLevel() < 1) {

            throw new LogicException(
                'Role changes require a database transaction.'
            );
        }

        $role->version = $role->version + 1;

        $role->updated_by = $administrator->id;

        if (!$role->save()) {

            throw new LogicException(
                'Unable to save the role changes.'
            );
        }

        $this->history->record(
            role: $role,
            administrator: $administrator,
            action: $action,
            before: $before,
            after: $this->history->snapshot($role),
            reason: $reason,
            affectedUsers: $this->history->affectedUsers($role)
        );

        return $role->load([
            'department',
            'permissions',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Role Name
    |--------------------------------------------------------------------------
    */

    private function validateName(string $name): void
    {
        $slug = Str::slug($name);

        if (
            mb_strlen($name) < 2
            || mb_strlen($name) > 150
            || $slug === ''
        ) {

            throw ValidationException::withMessages([
                'name' => [
                    'Please provide a valid role name.',
                ],
            ]);
        }

        if (in_array(
            $slug,
            config(
                'access_management.roles.protected_slugs',
                []
            ),
            true
        )) {

            throw ValidationException::withMessages([
                'name' => [
                    'This role name is reserved.',
                ],
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Department
    |--------------------------------------------------------------------------
    */

    private function validateDepartment(
        ?int $departmentId
    ): void {

        if ($departmentId === null) {
            return;
        }

        $department = PlatformDepartment::query()
            ->whereKey($departmentId)
            ->lockForUpdate()
            ->first();

        if (!$department || !$department->isActive()) {

            throw ValidationException::withMessages([
                'department_id' => [
                    'The selected department is unavailable.',
                ],
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Assignable Permissions
    |--------------------------------------------------------------------------
    */

    private function validatePermissions(
        array $permissions
    ): void {

        foreach ($permissions as $permission) {

            if (
                !is_string($permission)
                || !$this->registry->exists($permission)
                || !$this->registry->isAssignable($permission)
            ) {

                throw ValidationException::withMessages([
                    'permissions' => [
                        'The role contains unavailable or protected permissions.',
                    ],
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Common Change Validation
    |--------------------------------------------------------------------------
    */

    private function changeRules(): array
    {
        return [

            'version' => [
                'required',
                'integer',
                'min:1',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'confirmed' => [
                'required',
                'accepted',
            ],

        ];
    }

    private function reason(string $reason): string
    {
        $reason = trim($reason);

        if (
            mb_strlen($reason) < 5
            || mb_strlen($reason) > 500
        ) {

            throw ValidationException::withMessages([
                'reason' => [
                    'Please provide a valid change reason.',
                ],
            ]);
        }

        return $reason;
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Authorisation
    |--------------------------------------------------------------------------
    */

    private function authorize(
        User $administrator,
        string $ability
    ): void {

        abort_unless(
            config('access_management.enabled', false),
            403,
            'Access Management is currently disabled.'
        );

        abort_unless(
            $this->authorization->allows(
                $administrator,
                $ability
            ),
            403,
            'This administrative operation is not authorised.'
        );

        Gate::forUser($administrator)->authorize($ability);
    }
}