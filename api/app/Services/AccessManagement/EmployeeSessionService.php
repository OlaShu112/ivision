<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformEmployeeMfa;
use App\Models\PlatformEmployeeAuthChallenge;
use App\Models\PlatformEmployeeSession;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

use Laravel\Sanctum\PersonalAccessToken;

use LogicException;

class EmployeeSessionService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Session Management
    |--------------------------------------------------------------------------
    |
    | Handles authenticated employee sessions, session
    | expiration, concurrent session limits, inactivity,
    | logout and administrative session revocation.
    |
    */

    public function __construct(
        private readonly EmployeeAuthenticationService $authentication
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Session Configuration
    |--------------------------------------------------------------------------
    */

    private function lifetimeMinutes(): int
    {
        return max(
            1,
            min(
                480,
                (int) config(
                    'employee_security.sessions.lifetime_minutes',
                    480
                )
            )
        );
    }

    private function maximumConcurrentSessions(): int
    {
        return max(
            1,
            min(
                5,
                (int) config(
                    'employee_security.sessions.maximum_concurrent_sessions',
                    5
                )
            )
        );
    }

    private function tokenName(): string
    {
        return (string) config(
            'employee_security.sessions.token_name',
            'ivision-employee'
        );
    }

    private function tokenAbility(): string
    {
        return (string) config(
            'employee_security.sessions.token_ability',
            'employee:authenticated'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Access Availability
    |--------------------------------------------------------------------------
    */

    private function ensureAccessEnabled(): void
    {
        $this->authentication->ensureEnabled();

        abort_unless(
            config(
                'access_management.staff_access_enabled',
                false
            ),
            403,
            'Employee platform access is currently unavailable.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Employee Eligibility
    |--------------------------------------------------------------------------
    */

    private function validateEmployee(
        User $user,
        PlatformStaffProfile $staff,
        PlatformEmployeeMfa $mfa
    ): void {

        abort_unless(

            $this->authentication->isEligible(
                $user,
                $staff
            )

            && $this->authentication->hasAcceptedInvitation(
                $user
            )

            && (int) $mfa->user_id ===
                (int) $user->id

            && $mfa->isEnabled(),

            403,

            'Employee authentication is unavailable.'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Employee Account
    |--------------------------------------------------------------------------
    |
    | Called only after successful MFA verification
    | within the authentication transaction.
    |
    */

    private function activateEmployee(
        PlatformStaffProfile $staff
    ): void {

        if (
            $staff->status ===
                PlatformStaffProfile::STATUS_INVITED
        ) {

            $staff->status =
                PlatformStaffProfile::STATUS_ACTIVE;

            $staff->activated_at = now();

            $staff->save();

        }

        abort_unless(
            $staff->isActive(),
            403,
            'This employee account is not active.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Session Record
    |--------------------------------------------------------------------------
    |
    | Preserve the session record for historical
    | reporting while invalidating its access token.
    |
    */

    private function revokeSessionRecord(
        PlatformEmployeeSession $session,
        string $reason,
        ?int $revokedBy = null
    ): void {

        if ($session->isRevoked()) {
            return;
        }

        $tokenId =
            $session->personal_access_token_id;

        $session->revoked_at = now();

        $session->revoked_by = $revokedBy;

        $session->revocation_reason = $reason;

        $session->save();

        if ($tokenId !== null) {

            $user = User::query()
                ->find($session->user_id);

            if ($user) {

                PersonalAccessToken::query()

                    ->whereKey($tokenId)

                    ->where(
                        'tokenable_id',
                        $user->id
                    )

                    ->where(
                        'tokenable_type',
                        $user->getMorphClass()
                    )

                    ->delete();

            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Expired and Inactive Sessions
    |--------------------------------------------------------------------------
    */

    private function revokeInvalidSessions(
        int $userId
    ): void {

        $sessions = PlatformEmployeeSession::query()

            ->where('user_id', $userId)

            ->whereNull('revoked_at')

            ->orderBy('id')

            ->lockForUpdate()

            ->get();

        foreach ($sessions as $session) {

            if ($session->isExpired()) {

                $this->revokeSessionRecord(
                    $session,
                    'Session lifetime expired.'
                );

                continue;
            }

            if ($session->isInactive()) {

                $this->revokeSessionRecord(
                    $session,
                    'Session inactivity timeout exceeded.'
                );

                continue;
            }

            if (!$session->isActive()) {

                $this->revokeSessionRecord(
                    $session,
                    'Session authentication is no longer valid.'
                );

            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Enforce Concurrent Session Limit
    |--------------------------------------------------------------------------
    */

    private function enforceSessionLimit(
        int $userId
    ): void {

        $this->revokeInvalidSessions(
            $userId
        );

        $sessions = PlatformEmployeeSession::query()

            ->where('user_id', $userId)

            ->active()

            ->orderBy('authenticated_at')

            ->orderBy('id')

            ->lockForUpdate()

            ->get();

        $maximum =
            $this->maximumConcurrentSessions();

        $numberToRevoke = max(
            0,
            $sessions->count() - $maximum + 1
        );

        foreach (
            $sessions->take($numberToRevoke)
            as $session
        ) {

            $this->revokeSessionRecord(

                $session,

                'Revoked to enforce the concurrent employee session limit.'

            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Issue Session Following MFA Verification
    |--------------------------------------------------------------------------
    |
    | INTERNAL SERVICE METHOD ONLY.
    |
    | Must be called directly by EmployeeMfaService
    | after successful verification, within the same
    | database transaction and employee record locks.
    |
    | Never expose this method as an independent API
    | endpoint or accept these models from a client.
    |
    */

    public function issueAfterVerification(
        User $user,
        PlatformStaffProfile $staff,
        PlatformEmployeeMfa $mfa,
        PlatformEmployeeAuthChallenge $challenge,
        string $method,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {

        if (DB::transactionLevel() < 1) {

            throw new LogicException(
                'Employee session issuance requires an authentication transaction.'
            );

        }

        $this->ensureAccessEnabled();

        $this->validateEmployee(
            $user,
            $staff,
            $mfa
        );

        if (

            (int) $challenge->user_id !==
                (int) $user->id

            || !$challenge->isUsable()

            || $challenge->purpose !==
                PlatformEmployeeAuthChallenge::PURPOSE_MFA_VERIFY

            || $mfa->last_verified_at === null

            || !in_array(
                $method,
                ['totp', 'recovery'],
                true
            )

        ) {

            throw new LogicException(
                'A valid MFA verification context is required.'
            );

        }

        /*
         * Consume the challenge within the same
         * transaction as session creation.
         */

        $challenge->consumed_at = now();

        $challenge->save();

        /*
         * Activate first-time employees only
         * after successful security verification.
         */

        $this->activateEmployee(
            $staff
        );

        $this->enforceSessionLimit(
            $user->id
        );

        $authenticatedAt = now();

        $expiresAt = $authenticatedAt
            ->copy()
            ->addMinutes(
                $this->lifetimeMinutes()
            );

        /*
         * Respect a shorter global Sanctum
         * expiration policy, if configured.
         */

        $sanctumExpiration = (int) config(
            'sanctum.expiration',
            0
        );

        if ($sanctumExpiration > 0) {

            $globalExpiration =
                $authenticatedAt
                    ->copy()
                    ->addMinutes(
                        $sanctumExpiration
                    );

            if ($globalExpiration->lt($expiresAt)) {

                $expiresAt = $globalExpiration;

            }
        }

        /*
         * Employee tokens must never receive
         * unrestricted wildcard abilities.
         */

        $ability = $this->tokenAbility();

        if ($ability !== 'employee:authenticated') {

            throw new LogicException(
                'Invalid employee authentication token ability.'
            );

        }

        $accessToken = $user->createToken(

            $this->tokenName(),

            [$ability],

            $expiresAt

        );

        /*
        |--------------------------------------------------------------------------
        | Persist Employee Session
        |--------------------------------------------------------------------------
        */

        $session = new PlatformEmployeeSession();

        $session->session_uuid =
            (string) Str::uuid();

        $session->user_id = $user->id;

        $session->personal_access_token_id =
            $accessToken->accessToken->id;

        $session->ip_address = $ipAddress;

        $session->user_agent =
            $userAgent === null

                ? null

                : mb_substr(
                    $userAgent,
                    0,
                    1000
                );

        /*
         * Device metadata will be populated
         * by a dedicated device detection service.
         */

        $session->device_name = null;

        $session->browser = null;

        $session->operating_system = null;

        $session->authentication_method =
            $method === 'recovery'

                ? PlatformEmployeeSession::METHOD_PASSWORD_RECOVERY

                : PlatformEmployeeSession::METHOD_PASSWORD_TOTP;

        $session->mfa_verified_at =
            $mfa->last_verified_at;

        $session->authenticated_at =
            $authenticatedAt;

        $session->last_activity_at =
            $authenticatedAt;

        $session->expires_at = $expiresAt;

        $session->save();

        /*
        |--------------------------------------------------------------------------
        | Authenticated Employee Response
        |--------------------------------------------------------------------------
        */

        return [

            'authenticated' => true,

            'mfa_verified' => true,

            'token_type' => 'Bearer',

            'token' =>
                $accessToken->plainTextToken,

            'expires_at' =>
                $expiresAt->toIso8601String(),

            'employee' => [

                'id' => $user->id,

                'name' => $user->name,

                'email' => $user->email,

                'role' => $user->role,

                'employee_reference' =>
                    $staff->employee_reference,

                'job_title' =>
                    $staff->job_title,

                'department_id' =>
                    $staff->department_id,

                'status' =>
                    $staff->status,

            ],

            'session' => [

                'id' => $session->session_uuid,

                'authenticated_at' =>
                    $authenticatedAt
                        ->toIso8601String(),

                'expires_at' =>
                    $expiresAt
                        ->toIso8601String(),

                'authentication_method' =>
                    $session->authentication_method,

            ],

            'next_step' =>
                'employee_dashboard',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Current Employee Session
    |--------------------------------------------------------------------------
    */

    public function validateCurrentSession(
        User $user
    ): PlatformEmployeeSession {

        $this->ensureAccessEnabled();

        $token = $user->currentAccessToken();

        abort_unless(

            $user->role === 'staff'

            && $token instanceof PersonalAccessToken

            && $token->name === $this->tokenName()

            && (int) $token->tokenable_id ===
                (int) $user->id

            && $token->tokenable_type ===
                $user->getMorphClass()

            && $token->abilities === [
                $this->tokenAbility()
            ],

            401,

            'A valid employee session is required.'

        );

        return DB::transaction(
            function () use ($user, $token) {

                $staff = PlatformStaffProfile::query()

                    ->where('user_id', $user->id)

                    ->lockForUpdate()

                    ->first();

                $lockedUser = User::query()

                    ->lockForUpdate()

                    ->find($user->id);

                $mfa = PlatformEmployeeMfa::query()

                    ->where('user_id', $user->id)

                    ->lockForUpdate()

                    ->first();

                abort_unless(
                    $staff && $lockedUser && $mfa,
                    401,
                    'Employee session is unavailable.'
                );

                $this->validateEmployee(
                    $lockedUser,
                    $staff,
                    $mfa
                );

                abort_unless(
                    $staff->isActive(),
                    403,
                    'Employee account is not active.'
                );

                $session = PlatformEmployeeSession::query()

                    ->where('user_id', $user->id)

                    ->where(
                        'personal_access_token_id',
                        $token->id
                    )

                    ->lockForUpdate()

                    ->first();

                abort_unless(

                    $session

                    && $session->isActive(),

                    401,

                    'Your employee session has expired. Please sign in again.'

                );

                /*
                 * Avoid updating the database
                 * on every individual API request.
                 */

                $interval = max(
                    1,
                    min(
                        60,
                        (int) config(
                            'employee_security.sessions.activity_update_interval_seconds',
                            60
                        )
                    )
                );

                if (

                    $session->last_activity_at

                        ->lessThanOrEqualTo(
                            now()->subSeconds(
                                $interval
                            )
                        )

                ) {

                    $session->last_activity_at =
                        now();

                    $session->save();

                }

                return $session;

            },

            3

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Logout
    |--------------------------------------------------------------------------
    */

    public function logout(
        User $user
    ): void {

        $token = $user->currentAccessToken();

        abort_unless(

            $user->role === 'staff'

            && $token instanceof PersonalAccessToken

            && $token->name === $this->tokenName(),

            401

        );

        DB::transaction(
            function () use ($user, $token) {

                PlatformStaffProfile::query()

                    ->where('user_id', $user->id)

                    ->lockForUpdate()

                    ->first();

                User::query()

                    ->lockForUpdate()

                    ->findOrFail($user->id);

                $session = PlatformEmployeeSession::query()

                    ->where('user_id', $user->id)

                    ->where(
                        'personal_access_token_id',
                        $token->id
                    )

                    ->lockForUpdate()

                    ->first();

                if ($session) {

                    $this->revokeSessionRecord(

                        $session,

                        'Employee signed out.',

                        $user->id

                    );

                }

                $user->tokens()

                    ->whereKey($token->id)

                    ->delete();

            },

            3

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Session Revocation
    |--------------------------------------------------------------------------
    */

    public function revoke(
        User $administrator,
        int $sessionId,
        string $reason
    ): PlatformEmployeeSession {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.sessions.revoke'
        );

        $reason = trim($reason);

        abort_unless(

            mb_strlen($reason) >= 5

            && mb_strlen($reason) <= 500,

            422,

            'Provide a revocation reason between 5 and 500 characters.'

        );

        $original = PlatformEmployeeSession::query()

            ->findOrFail($sessionId);

        return DB::transaction(

            function () use (

                $administrator,

                $original,

                $reason

            ) {

                PlatformStaffProfile::query()

                    ->where(
                        'user_id',
                        $original->user_id
                    )

                    ->lockForUpdate()

                    ->first();

                User::query()

                    ->lockForUpdate()

                    ->findOrFail(
                        $original->user_id
                    );

                Gate::forUser(
                    $administrator
                )->authorize(
                    'platform.access.sessions.revoke'
                );

                $session = PlatformEmployeeSession::query()

                    ->lockForUpdate()

                    ->findOrFail(
                        $original->id
                    );

                $this->revokeSessionRecord(

                    $session,

                    $reason,

                    $administrator->id

                );

                return $session->refresh();

            },

            3

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Safe Session Representation
    |--------------------------------------------------------------------------
    */

    public function describe(
        PlatformEmployeeSession $session
    ): array {

        $session->loadMissing([
            'user:id,name,email,role',
            'revoker:id,name,email',
        ]);

        return [

            'id' => $session->id,

            'session_uuid' =>
                $session->session_uuid,

            'user_id' =>
                $session->user_id,

            'employee' =>
                $session->user,

            'ip_address' =>
                $session->ip_address,

            'device_name' =>
                $session->device_name,

            'browser' =>
                $session->browser,

            'operating_system' =>
                $session->operating_system,

            'authentication_method' =>
                $session->authentication_method,

            'status' =>
                $session->sessionStatus(),

            'mfa_verified_at' =>
                $session->mfa_verified_at,

            'authenticated_at' =>
                $session->authenticated_at,

            'last_activity_at' =>
                $session->last_activity_at,

            'expires_at' =>
                $session->expires_at,

            'revoked_at' =>
                $session->revoked_at,

            'revoked_by' =>
                $session->revoked_by,

            'revoker' =>
                $session->revoker,

            'revocation_reason' =>
                $session->revocation_reason,

            'created_at' =>
                $session->created_at,

        ];
    }
}