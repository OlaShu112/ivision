<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformRole;
use App\Models\PlatformUserRole;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StaffRoleAssignmentService
{
    public function __construct(
        private readonly StaffManagementService $staff,

        private readonly PermissionRegistryService $registry,

        private readonly AccessAuditService $audit
    ) {
    }

    public function describe(
        int $userId
    ): array {

        return PlatformUserRole::query()
            ->where('user_id', $userId)
            ->with('role')
            ->orderByDesc('assigned_at')
            ->get()
            ->map(function ($assignment) {

                return [
                    'id' => $assignment->id,

                    'role_id' => $assignment->role_id,

                    'role_name' => $assignment->role?->name,

                    'role_status' => $assignment->role?->status,

                    'assigned_by' => $assignment->assigned_by,

                    'assigned_at' => $assignment->assigned_at,

                    'expires_at' => $assignment->expires_at,

                    'revoked_at' => $assignment->revoked_at,

                    'revoked_by' => $assignment->revoked_by,

                    'revocation_reason' =>
                        $assignment->revocation_reason,

                    'assignment_active' =>
                        $assignment->isActive(),
                ];
            })
            ->values()
            ->all();
    }

    public function assign(
        User $administrator,
        int $userId,
        array $data
    ): array {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.users.assign-roles'
        );

        abort_if(
            $administrator->id === $userId,
            403,
            'Self-elevation is prohibited.'
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $data
        ) {

            $staff = $this->staff->find(
                $userId,
                true
            );

            abort_unless(
                in_array(
                    $staff->status,
                    ['invited', 'active'],
                    true
                ),
                409,
                'Roles cannot be assigned to this employee.'
            );

            $before = $this->describe($userId);

            $roleIds = array_values(
                array_unique(
                    array_map('intval', $data['role_ids'])
                )
            );

            sort($roleIds);

            $roles = PlatformRole::query()
                ->whereIn('id', $roleIds)
                ->where('scope', 'platform')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless(
                $roles->count() === count($roleIds),
                422,
                'One or more selected roles are invalid.'
            );

            foreach ($roles as $role) {

                abort_if(
                    $role->isProtected() ||
                    in_array(
                        $role->slug,
                        config(
                            'access_management.roles.protected_slugs',
                            ['super-administrator']
                        ),
                        true
                    ),
                    403,
                    'Protected roles cannot be assigned.'
                );

                abort_unless(
                    $role->isActive(),
                    422,
                    'Only active roles can be assigned.'
                );

                $permissions = $role->permissions()
                    ->pluck('permission')
                    ->all();

                abort_if(
                    empty($permissions),
                    422,
                    'Roles must contain verified permissions.'
                );

                foreach ($permissions as $permission) {

                    abort_unless(
                        $this->registry->exists($permission) &&
                        $this->registry->isAssignable($permission),
                        403,
                        'The role contains unavailable permissions.'
                    );
                }

                Gate::forUser($administrator)->authorize(
                    'platform.access.roles.assign-permissions',
                    [$permissions]
                );

                $assignment = PlatformUserRole::query()
                    ->where('user_id', $userId)
                    ->where('role_id', $role->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    $assignment &&
                    !$assignment->isRevoked() &&
                    !$assignment->isExpired()
                ) {
                    abort(
                        409,
                        'The employee already holds this role.'
                    );
                }

                $assignment ??= new PlatformUserRole();

                $assignment->user_id = $userId;

                $assignment->role_id = $role->id;

                $assignment->assigned_by =
                    $administrator->id;

                $assignment->assigned_at = now();

                $assignment->expires_at =
                    $data['expires_at'] ?? null;

                $assignment->revoked_at = null;

                $assignment->revoked_by = null;

                $assignment->revocation_reason = null;

                $assignment->save();
            }

            $after = $this->describe($userId);

            $this->audit->record(
                $administrator,
                'staff.roles.assigned',
                'staff',
                $userId,
                $before,
                $after,
                $data['reason']
            );

            return $after;

        }, 3);
    }

    public function revoke(
        User $administrator,
        int $userId,
        int $roleId,
        string $reason
    ): array {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.users.revoke-roles'
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $roleId,
            $reason
        ) {

            $staff = $this->staff->find(
                $userId,
                true
            );

            $before = $this->describe($userId);

            PlatformRole::query()
                ->where('scope', 'platform')
                ->lockForUpdate()
                ->findOrFail($roleId);

            $assignment = PlatformUserRole::query()
                ->where('user_id', $userId)
                ->where('role_id', $roleId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $assignment->isRevoked(),
                409,
                'This role assignment has already been revoked.'
            );

            $assignment->revoked_at = now();

            $assignment->revoked_by = $administrator->id;

            $assignment->revocation_reason = $reason;

            $assignment->save();

            $staff->user->tokens()->delete();

            $after = $this->describe($userId);

            $this->audit->record(
                $administrator,
                'staff.role.revoked',
                'staff',
                $userId,
                $before,
                $after,
                $reason
            );

            return $after;

        }, 3);
    }
}