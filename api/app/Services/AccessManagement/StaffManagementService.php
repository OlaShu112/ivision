<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformDepartment;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformUserRole;
use App\Models\PlatformUserInvitation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffManagementService
{
    public function __construct(
        private readonly AccessAuditService $audit
    ) {
    }

    private function authorize(
        User $administrator,
        string $action
    ): void {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.users.' . $action
        );
    }

    public function find(
        int $userId,
        bool $lock = false
    ): PlatformStaffProfile {

        $query = PlatformStaffProfile::query()
            ->where('user_id', $userId)
            ->whereHas(
                'user',
                fn ($query) =>
                    $query->where('role', 'staff')
            );

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    public function describe(
        PlatformStaffProfile $staff
    ): array {

        $staff->load([
            'user:id,name,email,role,email_verified_at',
            'department:id,name,code',
        ]);

        return [
            'id' => $staff->user_id,

            'staff_profile_id' => $staff->id,

            'first_name' => $staff->first_name,

            'last_name' => $staff->last_name,

            'name' => $staff->full_name,

            'email' => $staff->user->email,

            'employee_reference' =>
                $staff->employee_reference,

            'job_title' => $staff->job_title,

            'phone' => $staff->phone,

            'department_id' => $staff->department_id,

            'department' => $staff->department,

            'employment_type' => $staff->employment_type,

            'start_date' =>
                $staff->start_date?->format('Y-m-d'),

            'end_date' =>
                $staff->end_date?->format('Y-m-d'),

            'status' => $staff->status,

            'mfa_required' => $staff->mfa_required,

            'email_verified_at' =>
                $staff->user->email_verified_at,

            'roles_count' => PlatformUserRole::query()
                ->where('user_id', $staff->user_id)
                ->active()
                ->count(),

            'activated_at' => $staff->activated_at,

            'suspended_at' => $staff->suspended_at,

            'archived_at' => $staff->archived_at,

            'created_at' => $staff->created_at,

            'updated_at' => $staff->updated_at,
        ];
    }

    private function applyEmploymentData(
        PlatformStaffProfile $staff,
        array $data
    ): void {

        $departmentId = $data['department_id'] ?? null;

        if ($departmentId !== null) {

            $department = PlatformDepartment::query()
                ->whereKey($departmentId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $department,
                422,
                'Select an active department.'
            );
        }

        $staff->first_name = trim($data['first_name']);

        $staff->last_name = trim($data['last_name']);

        $staff->job_title = trim($data['job_title']);

        $staff->phone = $data['phone'] ?? null;

        $staff->department_id = $departmentId;

        $staff->employment_type =
            $data['employment_type'];

        $staff->start_date = $data['start_date'];

        $staff->end_date = $data['end_date'] ?? null;
    }

    public function create(
        User $administrator,
        array $data
    ): PlatformStaffProfile {

        $this->authorize($administrator, 'create');

        /*
         * Fail closed until all authentication entry points
         * have been reviewed and secured.
         */

        abort_unless(
            config(
                'access_management.staff_provisioning_enabled',
                false
            ),
            403,
            'Employee provisioning is not yet enabled.'
        );

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {

            $staff = new PlatformStaffProfile();

            $this->applyEmploymentData(
                $staff,
                $data
            );

            $user = new User();

            $user->name = trim(
                $data['first_name']
                . ' '
                . $data['last_name']
            );

            $user->email = strtolower(
                trim($data['email'])
            );

            $user->role = 'staff';

            $user->phone = $data['phone'] ?? null;

            $user->password = Hash::make(
                Str::random(64)
            );

            $user->email_verified_at = null;

            $user->save();

            $staff->user_id = $user->id;

            $staff->employee_reference =
                $data['employee_reference'];

            $staff->status =
                PlatformStaffProfile::STATUS_INVITED;

            $staff->mfa_required = true;

            $staff->created_by = $administrator->id;

            $staff->updated_by = $administrator->id;

            $staff->save();

            $this->audit->record(
                $administrator,
                'staff.created',
                'staff',
                $user->id,
                null,
                $this->describe($staff),
                $data['reason']
            );

            return $staff;

        }, 3);
    }

    public function update(
        User $administrator,
        int $userId,
        array $data
    ): PlatformStaffProfile {

        $this->authorize($administrator, 'update');

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $data
        ) {

            $staff = $this->find($userId, true);

            abort_if(
                $staff->isArchived(),
                409,
                'Archived employees cannot be modified.'
            );

            $before = $this->describe($staff);

            $this->applyEmploymentData(
                $staff,
                $data
            );

            $staff->updated_by = $administrator->id;

            $staff->save();

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($userId);

            abort_unless(
                $user->role === 'staff',
                409
            );

            $user->name = $staff->full_name;

            $user->phone = $staff->phone;

            $user->save();

            $this->audit->record(
                $administrator,
                'staff.updated',
                'staff',
                $userId,
                $before,
                $this->describe($staff),
                $data['reason']
            );

            return $staff;

        }, 3);
    }

    public function changeStatus(
        User $administrator,
        int $userId,
        string $action,
        string $reason
    ): PlatformStaffProfile {

        abort_unless(
            in_array(
                $action,
                ['suspend', 'archive'],
                true
            ),
            422
        );

        $this->authorize(
            $administrator,
            $action
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $action,
            $reason
        ) {

            abort_if(
                $administrator->id === $userId,
                403,
                'Self-suspension or archival is prohibited.'
            );

            $staff = $this->find($userId, true);

            abort_if(
                $staff->isArchived(),
                409,
                'This employee is already archived.'
            );

            abort_if(
                $action === 'suspend' &&
                $staff->isSuspended(),
                409,
                'This employee is already suspended.'
            );

            $before = $this->describe($staff);

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($userId);

            abort_unless(
                $user->role === 'staff',
                409
            );

            $user->tokens()->delete();

            $user->remember_token = null;

            $user->save();

            PlatformUserInvitation::query()
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revoked_by' => $administrator->id,
                    'revocation_reason' => $reason,
                    'updated_at' => now(),
                ]);

            if ($action === 'suspend') {

                $staff->status =
                    PlatformStaffProfile::STATUS_SUSPENDED;

                $staff->suspended_at = now();

                $staff->suspension_reason = $reason;

            } else {

                $staff->status =
                    PlatformStaffProfile::STATUS_ARCHIVED;

                $staff->archived_at = now();

                PlatformUserRole::query()
                    ->where('user_id', $userId)
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                        'revoked_by' => $administrator->id,
                        'revocation_reason' => $reason,
                        'updated_at' => now(),
                    ]);
            }

            $staff->updated_by = $administrator->id;

            $staff->save();

            $this->audit->record(
                $administrator,
                $action === 'suspend'
                    ? 'staff.suspended'
                    : 'staff.archived',
                'staff',
                $userId,
                $before,
                $this->describe($staff),
                $reason
            );

            return $staff;

        }, 3);
    }
}