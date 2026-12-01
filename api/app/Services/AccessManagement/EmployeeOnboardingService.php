<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformUserInvitation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeOnboardingService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Onboarding
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly StaffManagementService $staff,
        private readonly AccessAuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Onboarding Configuration
    |--------------------------------------------------------------------------
    */

    private function ensureEnabled(): void
    {
        abort_unless(
            config('access_management.enabled', false),
            403,
            'Employee onboarding is unavailable.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invalid Invitation Response
    |--------------------------------------------------------------------------
    */

    private function invalidInvitation(): never
    {
        abort(
            422,
            'This invitation is invalid, expired or no longer available. Please contact your administrator.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Find Invitation
    |--------------------------------------------------------------------------
    */

    private function findInvitation(
        string $token
    ): PlatformUserInvitation {

        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {

            $this->invalidInvitation();

        }

        $invitation = PlatformUserInvitation::query()

            ->where(
                'token_hash',
                hash('sha256', $token)
            )

            ->first();

        if (
            !$invitation
            || !$invitation->isUsable()
        ) {

            $this->invalidInvitation();

        }

        return $invitation;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Employee Eligibility
    |--------------------------------------------------------------------------
    */

    private function validateEmployee(
        User $user,
        PlatformStaffProfile $staff,
        PlatformUserInvitation $invitation
    ): void {

        if (

            $user->role !== 'staff'

            || $staff->status !==
                PlatformStaffProfile::STATUS_INVITED

            || $staff->archived_at !== null

            || $staff->suspended_at !== null

            || $user->email_verified_at !== null

            || (int) $staff->user_id !==
                (int) $invitation->user_id

            || (int) $user->id !==
                (int) $invitation->user_id

            || strcasecmp(
                $user->email,
                $invitation->email
            ) !== 0

            || (

                $staff->end_date

                && $staff->end_date->lt(today())

            )

        ) {

            $this->invalidInvitation();

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Inspect Invitation
    |--------------------------------------------------------------------------
    */

    public function inspect(
        string $token
    ): array {

        $this->ensureEnabled();

        $invitation = $this->findInvitation(
            $token
        );

        $user = User::query()
            ->find($invitation->user_id);

        $staff = PlatformStaffProfile::query()

            ->where(
                'user_id',
                $invitation->user_id
            )

            ->first();

        if (!$user || !$staff) {

            $this->invalidInvitation();

        }

        $this->validateEmployee(
            $user,
            $staff,
            $invitation
        );

        return [

            'valid' => true,

            'employee' => [

                'first_name' =>
                    $staff->first_name,

                'last_name' =>
                    $staff->last_name,

                'email' =>
                    $user->email,

                'job_title' =>
                    $staff->job_title,

            ],

            'expires_at' =>
                $invitation->expires_at,

            'mfa_required' =>

                (bool) $staff->mfa_required

                || (bool) config(
                    'access_management.security.require_mfa',
                    true
                ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Accept Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function accept(
        string $token,
        string $password
    ): array {

        $this->ensureEnabled();

        $original = $this->findInvitation(
            $token
        );

        $passwordHash = Hash::make($password);

        return DB::transaction(

            function () use (
                $original,
                $token,
                $passwordHash
            ) {

                /*
                 * Lock the employee record before
                 * modifying invitation or account data.
                 */

                $staff = $this->staff->find(
                    $original->user_id,
                    true
                );

                $user = User::query()

                    ->lockForUpdate()

                    ->findOrFail(
                        $original->user_id
                    );

                $invitation =
                    PlatformUserInvitation::query()

                        ->lockForUpdate()

                        ->findOrFail(
                            $original->id
                        );

                /*
                 * Revalidate the invitation inside
                 * the database transaction.
                 */

                if (

                    !$invitation->isUsable()

                    || !hash_equals(

                        $invitation->token_hash,

                        hash('sha256', $token)

                    )

                ) {

                    $this->invalidInvitation();

                }

                $this->validateEmployee(

                    $user,

                    $staff,

                    $invitation

                );

                $administrator = User::query()

                    ->where('role', 'admin')

                    ->find(
                        $invitation->invited_by
                    );

                abort_unless(

                    $administrator,

                    422,

                    'Please contact your administrator to obtain a new invitation.'

                );

                /*
                 * Capture the original state.
                 */

                $before = [

                    'invitation_status' =>
                        $invitation->status,

                    'employee_status' =>
                        $staff->status,

                    'email_verified' =>
                        false,

                ];

                /*
                 * Establish employee credentials.
                 */

                $user->password =
                    $passwordHash;

                $user->email_verified_at =
                    now();

                $user->remember_token =
                    null;

                $user->save();

                /*
                 * Consume the invitation.
                 */

                $invitation->status =
                    PlatformUserInvitation::STATUS_ACCEPTED;

                $invitation->accepted_at =
                    now();

                $invitation->save();

                /*
                 * Invalidate any other pending
                 * invitations for this employee.
                 */

                PlatformUserInvitation::query()

                    ->where(
                        'user_id',
                        $user->id
                    )

                    ->where(
                        'id',
                        '!=',
                        $invitation->id
                    )

                    ->where(
                        'status',
                        PlatformUserInvitation::STATUS_PENDING
                    )

                    ->update([

                        'status' =>
                            PlatformUserInvitation::STATUS_REVOKED,

                        'revoked_at' =>
                            now(),

                        'revoked_by' =>
                            null,

                        'revocation_reason' =>
                            'Another invitation was accepted.',

                        'updated_at' =>
                            now(),

                    ]);

                /*
                 * Invalidate previously issued
                 * authentication tokens.
                 */

                $user->tokens()->delete();

                /*
                 * Record invitation acceptance.
                 *
                 * The existing audit schema uses an
                 * administrator reference. Record the
                 * sponsoring administrator separately
                 * from the actual employee actor.
                 */

                $this->audit->record(

                    $administrator,

                    'invitation.accepted',

                    'invitation',

                    $invitation->id,

                    $before,

                    [

                        'invitation_status' =>
                            'accepted',

                        'employee_status' =>
                            $staff->status,

                        'employee_actor_id' =>
                            $user->id,

                        'actor_type' =>
                            'employee',

                        'sponsoring_administrator_id' =>
                            $administrator->id,

                        'email_verified' =>
                            true,

                        'accepted_at' =>
                            $invitation->accepted_at,

                    ],

                    'Employee accepted their invitation and established account credentials.'

                );

                /*
                 * Password creation does not grant
                 * administrative access.
                 *
                 * Employee activation and MFA
                 * are handled by the subsequent
                 * authentication onboarding stage.
                 */

                return [

                    'accepted' => true,

                    'email_verified' => true,

                    'employee_status' =>
                        $staff->status,

                    'mfa_required' =>

                        (bool) $staff->mfa_required

                        || (bool) config(
                            'access_management.security.require_mfa',
                            true
                        ),

                    'next_step' =>
                        'security_onboarding',

                ];

            },

            3

        );
    }
}