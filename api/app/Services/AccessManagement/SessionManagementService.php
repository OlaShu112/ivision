<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformEmployeeSession;
use App\Models\PlatformStaffProfile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SessionManagementService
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
            'platform.access.sessions.' . $action
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Session Query
    |--------------------------------------------------------------------------
    */

    private function query()
    {
        return PlatformEmployeeSession::query()
            ->with([
                'user:id,name,email,role',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Session Status
    |--------------------------------------------------------------------------
    */

    private function status(
        PlatformEmployeeSession $session
    ): string {

        return $session->sessionStatus();
    }

    /*
    |--------------------------------------------------------------------------
    | Session Representation
    |--------------------------------------------------------------------------
    */

    public function describe(
        PlatformEmployeeSession $session
    ): array {

        $session->loadMissing('user');

        $staff = PlatformStaffProfile::query()
            ->where('user_id', $session->user_id)
            ->first();

        return [

            'id' => $session->id,

            'session_uuid' => $session->session_uuid,

            'user_id' => $session->user_id,

            'employee' => [

                'id' => $session->user_id,

                'name' => $session->user?->name,

                'email' => $session->user?->email,

                'employee_reference' =>
                    $staff?->employee_reference,

                'job_title' => $staff?->job_title,

                'department_id' => $staff?->department_id,

                'status' => $staff?->status,

            ],

            'status' => $this->status($session),

            'ip_address' => $session->ip_address,

            'user_agent' => $session->user_agent,

            'device_name' => $session->device_name,

            'browser' => $session->browser,

            'operating_system' =>
                $session->operating_system,

            'authentication_method' =>
                $session->authentication_method,

            'mfa_verified' =>
                $session->mfa_verified_at !== null,

            'mfa_verified_at' =>
                $session->mfa_verified_at,

            'authenticated_at' =>
                $session->authenticated_at,

            'last_activity_at' =>
                $session->last_activity_at,

            'expires_at' => $session->expires_at,

            'revoked_at' => $session->revoked_at,

            'revoked_by' => $session->revoked_by,

            'revocation_reason' =>
                $session->revocation_reason,

            'created_at' => $session->created_at,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Session Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        User $administrator
    ): array {

        $this->authorize($administrator, 'view');

        $statistics = [

            'total' => 0,

            'active' => 0,

            'expired' => 0,

            'inactive' => 0,

            'revoked' => 0,

            'mfa_verified' => 0,

            'other' => 0,

        ];

        $this->query()->chunkById(
            200,
            function ($sessions) use (&$statistics) {

                foreach ($sessions as $session) {

                    $statistics['total']++;

                    $status = $this->status($session);

                    if (
                        in_array(
                            $status,
                            [
                                'active',
                                'expired',
                                'inactive',
                                'revoked',
                            ],
                            true
                        )
                    ) {

                        $statistics[$status]++;

                    } else {

                        $statistics['other']++;

                    }

                    if ($session->mfa_verified_at) {

                        $statistics['mfa_verified']++;

                    }
                }
            }
        );

        return $statistics;
    }

    /*
    |--------------------------------------------------------------------------
    | Session Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        User $administrator,
        array $filters
    ): array {

        $this->authorize($administrator, 'view');

        $query = $this->query();

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                $query
                    ->where(
                        'session_uuid',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'ip_address',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhereHas(
                        'user',
                        function ($user) use ($search) {

                            $user
                                ->where(
                                    'name',
                                    'like',
                                    '%' . $search . '%'
                                )
                                ->orWhere(
                                    'email',
                                    'like',
                                    '%' . $search . '%'
                                );
                        }
                    )
                    ->orWhereIn(
                        'user_id',
                        PlatformStaffProfile::query()
                            ->select('user_id')
                            ->where(
                                'employee_reference',
                                'like',
                                '%' . $search . '%'
                            )
                    );
            });
        }

        if (!empty($filters['user_id'])) {

            $query->where(
                'user_id',
                $filters['user_id']
            );
        }

        if (!empty($filters['authentication_method'])) {

            $query->where(
                'authentication_method',
                $filters['authentication_method']
            );
        }

        if (!empty($filters['date_from'])) {

            $query->whereDate(
                'authenticated_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {

            $query->whereDate(
                'authenticated_at',
                '<=',
                $filters['date_to']
            );
        }

        $page = max(
            1,
            (int) ($filters['page'] ?? 1)
        );

        $perPage = min(
            100,
            max(
                10,
                (int) ($filters['per_page'] ?? 20)
            )
        );

        $requestedStatus = $filters['status'] ?? null;

        $offset = ($page - 1) * $perPage;

        $total = 0;

        $items = [];

        foreach (
            $query
                ->orderByDesc('id')
                ->lazy(200)
            as $session
        ) {

            if (
                $requestedStatus &&
                $this->status($session) !== $requestedStatus
            ) {

                continue;
            }

            if (
                $total >= $offset &&
                count($items) < $perPage
            ) {

                $items[] = $this->describe($session);
            }

            $total++;
        }

        return [

            'data' => $items,

            'meta' => [

                'current_page' => $page,

                'per_page' => $perPage,

                'total' => $total,

                'last_page' => max(
                    1,
                    (int) ceil($total / $perPage)
                ),

            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Session Details
    |--------------------------------------------------------------------------
    */

    public function show(
        User $administrator,
        int $sessionId
    ): array {

        $this->authorize($administrator, 'view');

        $session = $this->query()
            ->findOrFail($sessionId);

        return $this->describe($session);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Revocation
    |--------------------------------------------------------------------------
    */

    private function revokeLocked(
        User $administrator,
        PlatformEmployeeSession $session,
        string $reason
    ): bool {

        if ($session->revoked_at !== null) {

            return false;
        }

        $before = $this->describe($session);

        $tokenId = $session->personal_access_token_id;

        if ($tokenId !== null && $session->user) {

            /*
             * Revoke only the token belonging to
             * this employee and this session.
             */

            $session->user
                ->tokens()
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

        $session->personal_access_token_id = null;

        $session->revoked_at = now();

        $session->revoked_by = $administrator->id;

        $session->revocation_reason = $reason;

        $session->save();

        $this->audit->record(

            $administrator,

            'session.revoked',

            'employee_session',

            $session->id,

            $before,

            $this->describe($session->refresh()),

            $reason

        );

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Individual Session
    |--------------------------------------------------------------------------
    */

    public function revoke(
        User $administrator,
        int $sessionId,
        string $reason
    ): array {

        $this->authorize($administrator, 'revoke');

        $reason = trim($reason);

        abort_unless(
            mb_strlen($reason) >= 5 &&
            mb_strlen($reason) <= 500,
            422,
            'A valid administrative reason is required.'
        );

        $existing = PlatformEmployeeSession::query()
            ->findOrFail($sessionId);

        return DB::transaction(function () use (
            $administrator,
            $existing,
            $sessionId,
            $reason
        ) {

            PlatformStaffProfile::query()
                ->where('user_id', $existing->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            User::query()
                ->whereKey($existing->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize($administrator, 'revoke');

            $session = PlatformEmployeeSession::query()
                ->whereKey($sessionId)
                ->where('user_id', $existing->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $revoked = $this->revokeLocked(
                $administrator,
                $session,
                $reason
            );

            return [

                'revoked' => $revoked,

                'session' => $this->describe(
                    $session->refresh()
                ),

            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Bulk Session Revocation
    |--------------------------------------------------------------------------
    */

    public function bulkRevoke(
        User $administrator,
        array $sessionIds,
        string $reason
    ): array {

        $this->authorize($administrator, 'revoke');

        $reason = trim($reason);

        abort_unless(
            mb_strlen($reason) >= 5 &&
            mb_strlen($reason) <= 500,
            422,
            'A valid administrative reason is required.'
        );

        $sessionIds = array_values(
            array_unique(
                array_map('intval', $sessionIds)
            )
        );

        abort_unless(
            count($sessionIds) >= 1 &&
            count($sessionIds) <= 100,
            422,
            'Select between 1 and 100 sessions.'
        );

        return DB::transaction(function () use (
            $administrator,
            $sessionIds,
            $reason
        ) {

            $existing = PlatformEmployeeSession::query()
                ->whereIn('id', $sessionIds)
                ->get(['id', 'user_id']);

            abort_unless(
                $existing->count() === count($sessionIds),
                404,
                'One or more sessions could not be found.'
            );

            $userIds = $existing
                ->pluck('user_id')
                ->unique()
                ->sort()
                ->values();

            foreach ($userIds as $userId) {

                PlatformStaffProfile::query()
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->firstOrFail();

                User::query()
                    ->whereKey($userId)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $this->authorize($administrator, 'revoke');

            $sessions = PlatformEmployeeSession::query()
                ->whereIn('id', $sessionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless(
                $sessions->count() === count($sessionIds),
                409,
                'The selected sessions have changed.'
            );

            $revoked = 0;

            $skipped = 0;

            foreach ($sessions as $session) {

                if (
                    $this->revokeLocked(
                        $administrator,
                        $session,
                        $reason
                    )
                ) {

                    $revoked++;

                } else {

                    $skipped++;
                }
            }

            return [

                'requested' => count($sessionIds),

                'revoked' => $revoked,

                'already_revoked' => $skipped,

            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke All Employee Sessions
    |--------------------------------------------------------------------------
    */

    public function revokeEmployeeSessions(
        User $administrator,
        int $userId,
        string $reason
    ): array {

        $this->authorize($administrator, 'revoke');

        Gate::forUser($administrator)->authorize(
            'platform.access.users.revoke-sessions'
        );

        $reason = trim($reason);

        abort_unless(
            mb_strlen($reason) >= 5 &&
            mb_strlen($reason) <= 500,
            422,
            'A valid administrative reason is required.'
        );

        return DB::transaction(function () use (
            $administrator,
            $userId,
            $reason
        ) {

            PlatformStaffProfile::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            User::query()
                ->whereKey($userId)
                ->where('role', 'staff')
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize($administrator, 'revoke');

            Gate::forUser($administrator)->authorize(
                'platform.access.users.revoke-sessions'
            );

            $sessions = PlatformEmployeeSession::query()
                ->where('user_id', $userId)
                ->whereNull('revoked_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $revoked = 0;

            foreach ($sessions as $session) {

                if (
                    $this->revokeLocked(
                        $administrator,
                        $session,
                        $reason
                    )
                ) {

                    $revoked++;
                }
            }

            return [

                'user_id' => $userId,

                'revoked' => $revoked,

            ];

        }, 3);
    }
}