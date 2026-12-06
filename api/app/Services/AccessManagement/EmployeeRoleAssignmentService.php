<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformRole;
use App\Models\PlatformUserRole;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformEmployeeSession;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

use Carbon\Carbon;

class EmployeeRoleAssignmentService
{
    public function __construct(
        private readonly AccessAuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Authorisation
    |--------------------------------------------------------------------------
    */

    private function authorize(
        User $administrator,
        string $action
    ): void {

        abort_unless(
            config('access_management.enabled', false),
            403,
            'Access Management is unavailable.'
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.users.' . $action
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Resolution
    |--------------------------------------------------------------------------
    */

    private function employee(
        int $userId,
        bool $lock = false
    ): PlatformStaffProfile {

        $query = PlatformStaffProfile::query()
            ->where('user_id', $userId)
            ->whereHas('user', function ($query) {

                $query->where('role', 'staff');

            });

        if ($lock) {

            $query->lockForUpdate();

        }

        return $query->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Reason
    |--------------------------------------------------------------------------
    */

    private function validateReason(
        string $reason
    ): string {

        $reason = trim($reason);

        abort_unless(
            mb_strlen($reason) >= 5 &&
            mb_strlen($reason) <= 500,
            422,
            'A valid administrative reason is required.'
        );

        return $reason;
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Representation
    |--------------------------------------------------------------------------
    */

    private function describe(
        PlatformUserRole $assignment
    ): array {

        $assignment->loadMissing([
            'role',
            'assigner',
            'revoker',
        ]);

        $status = match (true) {

            $assignment->isRevoked() => 'revoked',

            $assignment->isExpired() => 'expired',

            $assignment->isActive() => 'active',

            default => 'inactive',

        };

        return [

            'id' => $assignment->id,

            'user_id' => $assignment->user_id,

            'role_id' => $assignment->role_id,

            'role' => [

                'id' => $assignment->role?->id,

                'name' => $assignment->role?->name,

                'slug' => $assignment->role?->slug,

                'description' =>
                    $assignment->role?->description,

                'status' =>
                    $assignment->role?->status,

            ],

            'status' => $status,

            'assigned_at' => $assignment->assigned_at,

            'assigned_by' => $assignment->assigned_by,

            'assigned_by_name' =>
                $assignment->assigner?->name,

            'expires_at' => $assignment->expires_at,

            'revoked_at' => $assignment->revoked_at,

            'revoked_by' => $assignment->revoked_by,

            'revoked_by_name' =>
                $assignment->revoker?->name,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Role Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        User $administrator,
        int $userId
    ): array {

        $this->authorize($administrator, 'view');

        $this->employee($userId);

        $assignments = PlatformUserRole::query()

            ->where('user_id', $userId)

            ->with([
                'role',
                'assigner',
                'revoker',
            ])

            ->orderByDesc('assigned_at')

            ->orderByDesc('id')

            ->get();

        return $assignments

            ->map(
                fn ($assignment) =>
                    $this->describe($assignment)
            )

            ->values()

            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Role Eligibility
    |--------------------------------------------------------------------------
    */

    private function validateRole(
        PlatformRole $role
    ): void {

        abort_unless(
            $role->isActive(),
            422,
            'Only active roles can be assigned.'
        );

        abort_if(
            $role->isProtected(),
            403,
            'Protected system roles cannot be assigned.'
        );

        abort_unless(
            $role->scope === 'platform',
            422,
            'This role is not eligible for platform employees.'
        );

        abort_if(
            $role->slug === 'super-administrator',
            403,
            'The Super Administrator role is protected.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Available Employee Roles
    |--------------------------------------------------------------------------
    */

    public function availableRoles(
        User $administrator,
        int $userId
    ): array {

        $this->authorize(
            $administrator,
            'assign-roles'
        );

        $this->employee($userId);

        $assignedRoleIds = PlatformUserRole::query()

            ->where('user_id', $userId)

            ->whereNull('revoked_at')

            ->where(function ($query) {

                $query->whereNull('expires_at')

                    ->orWhere(
                        'expires_at',
                        '>',
                        now()
                    );

            })

            ->pluck('role_id');

        return PlatformRole::query()

            ->active()

            ->where('scope', 'platform')

            ->where('is_system', false)

            ->where('is_protected', false)

            ->where('slug', '!=', 'super-administrator')

            ->whereNotIn('id', $assignedRoleIds)

            ->orderBy('name')

            ->get([
                'id',
                'name',
                'slug',
                'description',
                'status',
                'department_id',
            ])

            ->toArray();
    }

    /*
    |--------------------------------------------------------------------------
    | Invalidate Employee Sessions Following Access Changes
    |--------------------------------------------------------------------------
    */

    private function invalidateSessions(
        User $administrator,
        User $employee
    ): int {

        abort_unless(
            DB::transactionLevel() > 0,
            500,
            'A database transaction is required.'
        );

        $sessions = PlatformEmployeeSession::query()

            ->where('user_id', $employee->id)

            ->whereNull('revoked_at')

            ->orderBy('id')

            ->lockForUpdate()

            ->get();

        $reason = 'Employee role assignments changed.';

        foreach ($sessions as $session) {

            $tokenId = $session->personal_access_token_id;

            $session->forceFill([

                'personal_access_token_id' => null,

                'revoked_at' => now(),

                'revoked_by' => $administrator->id,

                'revocation_reason' => $reason,

            ])->save();

            if ($tokenId !== null) {

                $employee->tokens()

                    ->whereKey($tokenId)

                    ->where(
                        'name',
                        config(
                            'employee_security.sessions.token_name',
                            'ivision-employee'
                        )
                    )

                    ->delete();

            }

            $this->audit->record(

                $administrator,

                'session.revoked',

                'employee_session',

                $session->id,

                [
                    'revoked_at' => null,
                ],

                [
                    'revoked_at' =>
                        $session->revoked_at,

                    'revoked_by' =>
                        $administrator->id,
                ],

                $reason

            );
        }

        return $sessions->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Assign Employee Roles
    |--------------------------------------------------------------------------
    */

    public function assign(
        User $administrator,
        int $userId,
        array $data
    ): array {

        $this->authorize(
            $administrator,
            'assign-roles'
        );

        abort_if(
            $administrator->id === $userId,
            403,
            'Self-assignment is prohibited.'
        );

        $reason = $this->validateReason(
            $data['reason']
        );

        $roleIds = array_values(
            array_unique(
                array_map('intval', $data['role_ids'])
            )
        );

        sort($roleIds);

        abort_unless(
            count($roleIds) >= 1 &&
            count($roleIds) <= 50,
            422,
            'Select between 1 and 50 roles.'
        );

        $expiresAt = !empty($data['expires_at'])

            ? Carbon::parse($data['expires_at'])

            : null;

        abort_if(
            $expiresAt &&
            $expiresAt->lessThanOrEqualTo(now()),
            422,
            'Assignment expiry must be in the future.'
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $roleIds,
            $expiresAt,
            $reason
        ) {

            $staff = $this->employee(
                $userId,
                true
            );

            $employee = User::query()

                ->whereKey($userId)

                ->where('role', 'staff')

                ->lockForUpdate()

                ->firstOrFail();

            $this->authorize(
                $administrator,
                'assign-roles'
            );

            abort_unless(
                in_array(
                    $staff->status,
                    ['invited', 'active'],
                    true
                ),
                422,
                'This employee is not eligible for role assignments.'
            );

            abort_if(
                $staff->end_date &&
                Carbon::parse($staff->end_date)
                    ->startOfDay()
                    ->lt(today()),
                422,
                'The employee employment period has ended.'
            );

            $roles = PlatformRole::query()

                ->whereIn('id', $roleIds)

                ->orderBy('id')

                ->lockForUpdate()

                ->get();

            abort_unless(
                $roles->count() === count($roleIds),
                404,
                'One or more selected roles were not found.'
            );

            foreach ($roles as $role) {

                $this->validateRole($role);

                $existing = PlatformUserRole::query()

                    ->where('user_id', $userId)

                    ->where('role_id', $role->id)

                    ->whereNull('revoked_at')

                    ->where(function ($query) {

                        $query->whereNull('expires_at')

                            ->orWhere(
                                'expires_at',
                                '>',
                                now()
                            );

                    })

                    ->exists();

                abort_if(
                    $existing,
                    409,
                    'The employee already has the role: '
                        . $role->name
                );
            }

            $assignments = [];

            foreach ($roles as $role) {

                $assignment = new PlatformUserRole();

                $assignment->forceFill([

                    'user_id' => $userId,

                    'role_id' => $role->id,

                    'assigned_by' => $administrator->id,

                    'assigned_at' => now(),

                    'expires_at' => $expiresAt,

                    'revoked_at' => null,

                    'revoked_by' => null,

                ])->save();

                $after = $this->describe($assignment);

                $this->audit->record(

                    $administrator,

                    'employee.role.assigned',

                    'employee_role_assignment',

                    $assignment->id,

                    [],

                    $after,

                    $reason

                );

                $assignments[] = $after;
            }

            $revokedSessions = $this->invalidateSessions(
                $administrator,
                $employee
            );

            return [

                'user_id' => $userId,

                'assigned_count' => count($assignments),

                'assignments' => $assignments,

                'revoked_sessions' => $revokedSessions,

            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Employee Role
    |--------------------------------------------------------------------------
    */

    public function revoke(
        User $administrator,
        int $userId,
        int $assignmentId,
        string $reason
    ): array {

        $this->authorize(
            $administrator,
            'revoke-roles'
        );

        $reason = $this->validateReason($reason);

        abort_if(
            $administrator->id === $userId,
            403,
            'Self-management is prohibited.'
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $assignmentId,
            $reason
        ) {

            $this->employee(
                $userId,
                true
            );

            $employee = User::query()

                ->whereKey($userId)

                ->where('role', 'staff')

                ->lockForUpdate()

                ->firstOrFail();

            $this->authorize(
                $administrator,
                'revoke-roles'
            );

            $assignment = PlatformUserRole::query()

                ->whereKey($assignmentId)

                ->where('user_id', $userId)

                ->lockForUpdate()

                ->firstOrFail();

            abort_if(
                $assignment->isRevoked(),
                409,
                'This role assignment has already been revoked.'
            );

            $before = $this->describe($assignment);

            $assignment->forceFill([

                'revoked_at' => now(),

                'revoked_by' => $administrator->id,

            ])->save();

            $after = $this->describe(
                $assignment->refresh()
            );

            $this->audit->record(

                $administrator,

                'employee.role.revoked',

                'employee_role_assignment',

                $assignment->id,

                $before,

                $after,

                $reason

            );

            $revokedSessions = $this->invalidateSessions(
                $administrator,
                $employee
            );

            return [

                'revoked' => true,

                'assignment' => $after,

                'revoked_sessions' => $revokedSessions,

            ];

        }, 3);
    }
}