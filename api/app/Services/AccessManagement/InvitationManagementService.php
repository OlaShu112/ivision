<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformUserInvitation;

use App\Mail\AccessManagement\EmployeeInvitationMail;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

use Throwable;

class InvitationManagementService
{
    public function __construct(
        private readonly AccessAuditService $audit,
        private readonly StaffManagementService $staff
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
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.invitations.' . $action
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invitation Description
    |--------------------------------------------------------------------------
    */

    public function describe(
        PlatformUserInvitation $invitation
    ): array {

        $invitation->loadMissing([
            'user:id,name,email,role',
            'inviter:id,name,email',
            'revoker:id,name,email',
        ]);

        $status = $invitation->status;

        if (
            $status === 'pending'
            && $invitation->isExpired()
        ) {
            $status = 'expired';
        }

        return [

            'id' => $invitation->id,

            'user_id' => $invitation->user_id,

            'employee' => $invitation->user,

            'email' => $invitation->email,

            'status' => $status,

            'invited_by' => $invitation->invited_by,

            'inviter' => $invitation->inviter,

            'sent_at' => $invitation->sent_at,

            'expires_at' => $invitation->expires_at,

            'accepted_at' => $invitation->accepted_at,

            'revoked_at' => $invitation->revoked_at,

            'revoked_by' => $invitation->revoked_by,

            'revoker' => $invitation->revoker,

            'revocation_reason' =>
                $invitation->revocation_reason,

            'created_at' => $invitation->created_at,

            'updated_at' => $invitation->updated_at,

            'delivery_status' =>
                $invitation->sent_at
                    ? 'sent'
                    : 'not_confirmed',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Invitation Query
    |--------------------------------------------------------------------------
    */

    private function query()
    {
        return PlatformUserInvitation::query()

            ->whereHas(
                'user',
                fn ($query) =>
                    $query->where('role', 'staff')
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Invitation Register
    |--------------------------------------------------------------------------
    */

    public function index(
        User $administrator,
        array $filters
    ): LengthAwarePaginator {

        $this->authorize($administrator, 'view');

        $query = $this->query()->with([
            'user:id,name,email,role',
            'inviter:id,name,email',
            'revoker:id,name,email',
        ]);

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                $query->where(
                    'email',
                    'like',
                    '%' . $search . '%'
                )

                ->orWhereHas(
                    'user',
                    fn ($userQuery) =>
                        $userQuery->where(
                            'name',
                            'like',
                            '%' . $search . '%'
                        )
                );

            });
        }

        $status = $filters['status'] ?? null;

        if ($status === 'pending') {

            $query->pending();

        } elseif ($status === 'expired') {

            $query->where(function ($query) {

                $query->where('status', 'expired')

                    ->orWhere(function ($query) {

                        $query->where('status', 'pending')

                            ->where(
                                'expires_at',
                                '<=',
                                now()
                            );

                    });

            });

        } elseif (
            in_array(
                $status,
                ['accepted', 'revoked'],
                true
            )
        ) {

            $query->where('status', $status);
        }

        return $query

            ->orderByDesc('created_at')

            ->orderByDesc('id')

            ->paginate(
                $filters['per_page'] ?? 25
            )

            ->through(
                fn ($invitation) =>
                    $this->describe($invitation)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Invitation Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        User $administrator
    ): array {

        $this->authorize($administrator, 'view');

        $query = $this->query();

        return [

            'total' =>
                (clone $query)->count(),

            'pending' =>
                (clone $query)->pending()->count(),

            'accepted' =>
                (clone $query)
                    ->where('status', 'accepted')
                    ->count(),

            'revoked' =>
                (clone $query)
                    ->where('status', 'revoked')
                    ->count(),

            'expired' =>
                (clone $query)
                    ->where(function ($query) {

                        $query->where('status', 'expired')

                            ->orWhere(function ($query) {

                                $query
                                    ->where('status', 'pending')
                                    ->where(
                                        'expires_at',
                                        '<=',
                                        now()
                                    );

                            });

                    })
                    ->count(),

            'awaiting_delivery' =>
                (clone $query)
                    ->pending()
                    ->whereNull('sent_at')
                    ->count(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Employee Eligibility
    |--------------------------------------------------------------------------
    */

    private function eligibleEmployee(
        int $userId
    ): User {

        $staff = $this->staff->find(
            $userId,
            true
        );

        abort_unless(
            $staff->status ===
                PlatformStaffProfile::STATUS_INVITED,
            409,
            'Only employees awaiting onboarding can receive invitations.'
        );

        abort_if(
            $staff->end_date
            && $staff->end_date->lt(today()),
            409,
            'The employment period has ended.'
        );

        $user = User::query()

            ->lockForUpdate()

            ->findOrFail($userId);

        abort_unless(
            $user->role === 'staff',
            409,
            'The selected account is not an employee account.'
        );

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Secure Invitation Token
    |--------------------------------------------------------------------------
    */

    private function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function create(
        User $administrator,
        array $data
    ): array {

        $this->authorize($administrator, 'create');

        $token = $this->generateToken();

        $invitation = DB::transaction(
            function () use (
                $administrator,
                $data,
                $token
            ) {

                $user = $this->eligibleEmployee(
                    (int) $data['user_id']
                );

                abort_if(

                    PlatformUserInvitation::query()

                        ->where('user_id', $user->id)

                        ->where('status', 'accepted')

                        ->exists(),

                    409,

                    'This employee has already accepted an invitation.'
                );

                abort_if(

                    PlatformUserInvitation::query()

                        ->where('user_id', $user->id)

                        ->pending()

                        ->exists(),

                    409,

                    'This employee already has a pending invitation.'
                );

                $invitation =
                    new PlatformUserInvitation();

                $invitation->user_id = $user->id;

                $invitation->email = $user->email;

                $invitation->token_hash =
                    hash('sha256', $token);

                $invitation->status = 'pending';

                $invitation->invited_by =
                    $administrator->id;

                $invitation->expires_at =
                    now()->addHours(48);

                $invitation->save();

                $this->audit->record(

                    $administrator,

                    'invitation.created',

                    'invitation',

                    $invitation->id,

                    null,

                    $this->describe($invitation),

                    $data['reason']

                );

                return $invitation;

            },
            3
        );

        return $this->deliver(
            $administrator,
            $invitation,
            $token
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Resend Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function resend(
        User $administrator,
        int $invitationId
    ): array {

        $this->authorize($administrator, 'resend');

        $original = $this->query()
            ->findOrFail($invitationId);

        $token = $this->generateToken();

        $invitation = DB::transaction(
            function () use (
                $administrator,
                $original,
                $token
            ) {

                $user = $this->eligibleEmployee(
                    $original->user_id
                );

                $invitation = $this->query()

                    ->lockForUpdate()

                    ->findOrFail($original->id);

                abort_unless(

                    in_array(
                        $invitation->status,
                        ['pending', 'expired'],
                        true
                    ),

                    409,

                    'Accepted or revoked invitations cannot be resent.'
                );

                abort_if(

                    PlatformUserInvitation::query()

                        ->where('user_id', $user->id)

                        ->where('status', 'accepted')

                        ->exists(),

                    409,

                    'This employee has already accepted an invitation.'
                );

                abort_if(

                    PlatformUserInvitation::query()

                        ->where('user_id', $user->id)

                        ->where('id', '!=', $invitation->id)

                        ->pending()

                        ->exists(),

                    409,

                    'A newer pending invitation already exists.'
                );

                abort_if(

                    $invitation->updated_at

                    && $invitation->updated_at->gt(
                        now()->subMinutes(5)
                    ),

                    429,

                    'Please wait five minutes before resending.'
                );

                $before = $this->describe($invitation);

                $invitation->email = $user->email;

                $invitation->token_hash =
                    hash('sha256', $token);

                $invitation->status = 'pending';

                $invitation->expires_at =
                    now()->addHours(48);

                $invitation->sent_at = null;

                $invitation->save();

                $this->audit->record(

                    $administrator,

                    'invitation.resent',

                    'invitation',

                    $invitation->id,

                    $before,

                    $this->describe($invitation),

                    'Administrator requested a new invitation link.'

                );

                return $invitation;

            },
            3
        );

        return $this->deliver(
            $administrator,
            $invitation,
            $token
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function revoke(
        User $administrator,
        int $invitationId,
        string $reason
    ): array {

        $this->authorize($administrator, 'revoke');

        $original = $this->query()
            ->findOrFail($invitationId);

        return DB::transaction(
            function () use (
                $administrator,
                $original,
                $reason
            ) {

                $this->staff->find(
                    $original->user_id,
                    true
                );

                $invitation = $this->query()

                    ->lockForUpdate()

                    ->findOrFail($original->id);

                abort_unless(

                    in_array(
                        $invitation->status,
                        ['pending', 'expired'],
                        true
                    ),

                    409,

                    'This invitation cannot be revoked.'
                );

                $before = $this->describe($invitation);

                $invitation->status = 'revoked';

                $invitation->revoked_at = now();

                $invitation->revoked_by =
                    $administrator->id;

                $invitation->revocation_reason =
                    trim($reason);

                $invitation->save();

                $this->audit->record(

                    $administrator,

                    'invitation.revoked',

                    'invitation',

                    $invitation->id,

                    $before,

                    $this->describe($invitation),

                    $reason

                );

                return $this->describe($invitation);

            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deliver Invitation Email
    |--------------------------------------------------------------------------
    */

    private function deliver(
        User $administrator,
        PlatformUserInvitation $invitation,
        string $token
    ): array {

        /*
         * Do not send usable onboarding links until the
         * acceptance endpoint and authentication checks
         * have been implemented and verified.
         */

        if (!config(
            'access_management.invitations.delivery_enabled',
            false
        )) {

            return [

                'data' => $this->describe($invitation),

                'email_sent' => false,

                'message' =>
                    'Invitation registered. Email delivery is not configured yet.',

            ];
        }

        $frontendUrl = rtrim(
            (string) config(
                'access_management.invitations.frontend_url'
            ),
            '/'
        );

        abort_unless(

            filter_var(
                $frontendUrl,
                FILTER_VALIDATE_URL
            )

            && (

                str_starts_with(
                    $frontendUrl,
                    'https://'
                )

                || (

                    app()->environment('local')

                    && parse_url(
                        $frontendUrl,
                        PHP_URL_HOST
                    ) === 'localhost'

                )

            ),

            503,

            'The employee onboarding URL is not configured correctly.'
        );

        $invitationUrl =

            $frontendUrl

            . '/employee/accept-invitation'

            . '#token='

            . rawurlencode($token);

        $user = User::query()
            ->findOrFail($invitation->user_id);

        $sent = false;

        try {

            Mail::to($invitation->email)->send(

                new EmployeeInvitationMail(

                    $user->name,

                    $invitation->email,

                    $invitationUrl,

                    $invitation->expires_at

                        ->copy()

                        ->timezone('Europe/London')

                        ->format('d M Y, H:i T')

                )

            );

            $sent = true;

        } catch (Throwable $exception) {

            /*
             * Avoid logging invitation tokens or
             * sensitive email transport contents.
             */

            logger()->warning(
                'IVISION employee invitation delivery failed.',
                [
                    'invitation_id' => $invitation->id,
                    'exception_type' => get_class($exception),
                ]
            );
        }

        if ($sent) {

            DB::transaction(function () use (
                $administrator,
                $invitation,
                $token
            ) {

                $current = $this->query()

                    ->lockForUpdate()

                    ->findOrFail($invitation->id);

                if (

                    !$current->isUsable()

                    || !hash_equals(

                        $current->token_hash,

                        hash('sha256', $token)

                    )

                ) {
                    return;
                }

                $before = $this->describe($current);

                $current->sent_at = now();

                $current->save();

                $this->audit->record(

                    $administrator,

                    'invitation.email_sent',

                    'invitation',

                    $current->id,

                    $before,

                    $this->describe($current),

                    'Invitation submitted to the configured mail transport.'

                );

            });
        }

        $invitation->refresh();

        return [

            'data' => $this->describe($invitation),

            'email_sent' => $sent,

            'message' => $sent

                ? 'Invitation submitted to the email service.'

                : 'Invitation registered, but email delivery could not be confirmed.',

        ];
    }
}