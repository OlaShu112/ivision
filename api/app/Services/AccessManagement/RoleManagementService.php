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

class RoleManagementService
{
    public function __construct(
        private readonly PermissionRegistryService $registry,

        private readonly RoleHistoryService $history
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create Custom Role
    |--------------------------------------------------------------------------
    */

    public function create(
        User $administrator,
        array $data
    ): PlatformRole {

        abort_unless(
            config('access_management.enabled', false),
            403,
            'Access Management is currently disabled.'
        );

        Gate::forUser($administrator)
            ->authorize('platform.access.roles.create');

        $validated = validator($data, [

            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'department_id' => [
                'nullable',
                'integer',
            ],

            'scope' => [
                'required',
                'in:platform',
            ],

            'status' => [
                'required',
                'in:draft',
            ],

            'permissions' => [
                'present',
                'array',
                'max:500',
            ],

            'permissions.*' => [
                'required',
                'string',
                'distinct',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

        ])->validate();

        $name = trim($validated['name']);

        $reason = trim($validated['reason']);

        $slug = Str::slug($name);

        if (
            mb_strlen($name) < 2
            || mb_strlen($reason) < 5
            || $slug === ''
        ) {

            throw ValidationException::withMessages([

                'name' => [
                    'A valid role name and change reason are required.',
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
                    'This role name is reserved for a protected system role.',
                ],

            ]);
        }

        $permissions = array_values(
            array_unique(
                $validated['permissions']
            )
        );

        foreach ($permissions as $permission) {

            if (
                !$this->registry->exists($permission)
                || !$this->registry->isAssignable($permission)
            ) {

                throw ValidationException::withMessages([

                    'permissions' => [
                        "Permission {$permission} cannot be assigned.",
                    ],

                ]);
            }
        }

        if ($permissions !== []) {

            Gate::forUser($administrator)
                ->authorize(
                    'platform.access.roles.assign-permissions',
                    [$permissions]
                );
        }

        return DB::transaction(
            function () use (
                $administrator,
                $validated,
                $name,
                $slug,
                $permissions,
                $reason
            ) {

                if (!empty($validated['department_id'])) {

                    $department =
                        PlatformDepartment::query()
                            ->whereKey(
                                $validated['department_id']
                            )
                            ->lockForUpdate()
                            ->first();

                    if (
                        !$department
                        || !$department->isActive()
                    ) {

                        throw ValidationException::withMessages([

                            'department_id' => [
                                'The selected department is unavailable.',
                            ],

                        ]);
                    }
                }

                $exists = PlatformRole::query()
                    ->where('name', $name)
                    ->orWhere('slug', $slug)
                    ->exists();

                if ($exists) {

                    throw ValidationException::withMessages([

                        'name' => [
                            'A role with this name already exists.',
                        ],

                    ]);
                }

                $role = new PlatformRole();

                $role->name =
                    $name;

                $role->slug =
                    $slug;

                $role->description =
                    $validated['description'] ?? null;

                $role->department_id =
                    $validated['department_id'] ?? null;

                $role->scope =
                    PlatformRole::SCOPE_PLATFORM;

                $role->status =
                    PlatformRole::STATUS_DRAFT;

                $role->is_system =
                    false;

                $role->is_protected =
                    false;

                $role->version =
                    1;

                $role->created_by =
                    $administrator->id;

                $role->updated_by =
                    $administrator->id;

                if (!$role->save()) {

                    throw new LogicException(
                        'Unable to create the platform role.'
                    );
                }

                foreach ($permissions as $permission) {

                    $record =
                        new PlatformRolePermission();

                    $record->role_id =
                        $role->id;

                    $record->permission =
                        $permission;

                    $record->granted_by =
                        $administrator->id;

                    $record->granted_at =
                        now();

                    if (!$record->save()) {

                        throw new LogicException(
                            'Unable to record role permission.'
                        );
                    }
                }

                $this->history->record(

                    role: $role,

                    administrator: $administrator,

                    action: 'role.created',

                    before: null,

                    after: $this->history->snapshot(
                        $role
                    ),

                    reason: $reason,

                    affectedUsers: 0

                );

                return $role->load([
                    'department',
                    'permissions',
                ]);
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Format Role Details
    |--------------------------------------------------------------------------
    */

    public function describe(
        PlatformRole $role
    ): array {

        return [

            ...$this->history->snapshot($role),

            'department' =>
                $role->department
                    ?->only([
                        'id',
                        'name',
                        'code',
                    ]),

            'permission_count' =>
                $role->permissions()->count(),

            'assigned_users_count' =>
                $this->history->affectedUsers($role),

            'created_by' =>
                $role->created_by,

            'updated_by' =>
                $role->updated_by,

            'created_at' =>
                $role->created_at
                    ?->toIso8601String(),

            'updated_at' =>
                $role->updated_at
                    ?->toIso8601String(),

        ];
    }
}