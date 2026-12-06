<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformUserInvitation;
use App\Models\PlatformEmployeeMfa;
use App\Models\PlatformEmployeeAuthChallenge;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class EmployeeAuthenticationService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication Service
    |--------------------------------------------------------------------------
    |
    | Responsible for employee credential verification,
    | employment eligibility, authentication rate limiting
    | and secure MFA authentication challenges.
    |
    | This service does not issue authenticated access tokens.
    |
    */

    private const DUMMY_HASH =
        '$2y$12$h2mFYJXyCe1enuWLHnaWFuBtzxAtIsTn9CFiCUeAuZj9rNVNITjMa';

    /*
    |--------------------------------------------------------------------------
    | Authentication Availability
    |--------------------------------------------------------------------------
    */

    public function ensureEnabled(): void
    {
        abort_unless(

            config('access_management.enabled', false)

            && config('employee_security.enabled', false),

            403,

            'Employee authentication is currently unavailable.'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invalid Credentials
    |--------------------------------------------------------------------------
    */

    private function invalidCredentials(): never
    {
        throw ValidationException::withMessages([

            'email' => [
                'These credentials do not match our records.',
            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication Rate Limiting
    |--------------------------------------------------------------------------
    */

    private function accountThrottleKey(
        string $email
    ): string {

        return 'ivision:employee:login:account:'
            . hash('sha256', $email);
    }

    private function ipThrottleKey(
        ?string $ipAddress
    ): string {

        return 'ivision:employee:login:ip:'
            . hash(
                'sha256',
                $ipAddress ?? 'unknown'
            );
    }

    private function maximumAttempts(): int
    {
        return max(

            1,

            (int) config(
                'employee_security.password.maximum_login_attempts',
                5
            )

        );
    }

    private function lockoutSeconds(): int
    {
        return max(

            1,

            (int) config(
                'employee_security.password.lockout_seconds',
                300
            )

        );
    }

    private function ensureNotRateLimited(
        string $accountKey,
        string $ipKey
    ): void {

        $accountLimited = RateLimiter::tooManyAttempts(

            $accountKey,

            $this->maximumAttempts()

        );

        $ipLimited = RateLimiter::tooManyAttempts(

            $ipKey,

            $this->maximumAttempts() * 5

        );

        if (!$accountLimited && !$ipLimited) {
            return;
        }

        $seconds = max(

            1,

            $accountLimited
                ? RateLimiter::availableIn($accountKey)
                : 0,

            $ipLimited
                ? RateLimiter::availableIn($ipKey)
                : 0

        );

        abort(

            429,

            "Too many authentication attempts. Please try again in {$seconds} seconds.",

            [
                'Retry-After' => (string) $seconds,
            ]

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Security Event Logging
    |--------------------------------------------------------------------------
    */

    private function recordSecurityEvent(
        string $event,
        ?int $userId = null
    ): void {

        Log::notice(

            'IVISION employee authentication event.',

            [
                'event' => $event,

                'employee_user_id' => $userId,

                'occurred_at' => now()->toIso8601String(),
            ]

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Record Authentication Failure
    |--------------------------------------------------------------------------
    */

    private function authenticationFailed(
        string $accountKey,
        string $ipKey
    ): never {

        RateLimiter::hit(

            $accountKey,

            $this->lockoutSeconds()

        );

        RateLimiter::hit(

            $ipKey,

            $this->lockoutSeconds()

        );

        if (
            config(
                'employee_security.audit.login_failure',
                true
            )
        ) {

            $this->recordSecurityEvent(
                'employee.authentication.failed'
            );

        }

        $this->invalidCredentials();
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Employment Eligibility
    |--------------------------------------------------------------------------
    */

    public function isEligible(
        User $user,
        PlatformStaffProfile $staff
    ): bool {

        if (

            $user->role !== 'staff'

            || (int) $staff->user_id !==
                (int) $user->id

            || $user->email_verified_at === null

            || !in_array(

                $staff->status,

                [
                    PlatformStaffProfile::STATUS_INVITED,

                    PlatformStaffProfile::STATUS_ACTIVE,
                ],

                true

            )

            || $staff->suspended_at !== null

            || $staff->archived_at !== null

        ) {

            return false;

        }

        /*
         * Employment must have commenced.
         */

        if (

            $staff->start_date === null

            || $staff->start_date->gt(today())

        ) {

            return false;

        }

        /*
         * Employment must not have expired.
         */

        if (

            $staff->end_date !== null

            && $staff->end_date->lt(today())

        ) {

            return false;

        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Accepted Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function hasAcceptedInvitation(
        User $user
    ): bool {

        return PlatformUserInvitation::query()

            ->where('user_id', $user->id)

            ->where('email', $user->email)

            ->where(
                'status',
                PlatformUserInvitation::STATUS_ACCEPTED
            )

            ->whereNotNull('accepted_at')

            ->whereNull('revoked_at')

            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Determine MFA Authentication Requirement
    |--------------------------------------------------------------------------
    */

    private function determineChallengePurpose(
        PlatformStaffProfile $staff,
        ?PlatformEmployeeMfa $mfa
    ): ?string {

        /*
         * Disabled MFA requires an authorised recovery
         * or administrative reset process.
         */

        if ($mfa && $mfa->isDisabled()) {

            return null;

        }

        /*
         * Existing confirmed MFA must be verified.
         */

        if ($mfa && $mfa->isConfirmed()) {

            return $mfa->isEnabled()

                ? PlatformEmployeeAuthChallenge::PURPOSE_MFA_VERIFY

                : null;

        }

        /*
         * Active employees must never silently
         * re-enrol MFA using only their password.
         */

        if (
            $staff->status ===
            PlatformStaffProfile::STATUS_ACTIVE
        ) {

            return null;

        }

        /*
         * First-time employee security onboarding.
         */

        return PlatformEmployeeAuthChallenge::PURPOSE_MFA_SETUP;
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Previous Authentication Challenges
    |--------------------------------------------------------------------------
    */

    private function revokePreviousChallenges(
        int $userId
    ): void {

        PlatformEmployeeAuthChallenge::query()

            ->where('user_id', $userId)

            ->whereNull('consumed_at')

            ->whereNull('revoked_at')

            ->update([

                'revoked_at' => now(),

                'revocation_reason' =>
                    'Superseded by a new authentication challenge.',

                'updated_at' => now(),

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Secure Authentication Challenge
    |--------------------------------------------------------------------------
    */

    private function createChallenge(
        User $user,
        string $purpose,
        ?string $ipAddress,
        ?string $userAgent
    ): array {

        $tokenBytes = max(

            32,

            min(

                64,

                (int) config(
                    'employee_security.challenges.token_bytes',
                    32
                )

            )

        );

        $plainToken = bin2hex(
            random_bytes($tokenBytes)
        );

        $expiresAt = now()->addMinutes(

            max(

                1,

                min(

                    10,

                    (int) config(
                        'employee_security.challenges.expiry_minutes',
                        5
                    )

                )

            )

        );

        $challenge = new PlatformEmployeeAuthChallenge();

        $challenge->user_id = $user->id;

        $challenge->token_hash = hash(
            'sha256',
            $plainToken
        );

        $challenge->purpose = $purpose;

        $challenge->attempts = 0;

        $challenge->max_attempts = max(

            1,

            min(

                5,

                (int) config(
                    'employee_security.challenges.maximum_attempts',
                    5
                )

            )

        );

        $challenge->ip_address = $ipAddress;

        $challenge->user_agent = $userAgent === null

            ? null

            : mb_substr($userAgent, 0, 1000);

        $challenge->expires_at = $expiresAt;

        $challenge->save();

        return [

            'authenticated' => false,

            'credentials_verified' => true,

            'mfa_required' => true,

            'challenge_token' => $plainToken,

            'challenge_purpose' => $purpose,

            'expires_at' =>
                $expiresAt->toIso8601String(),

            'next_step' => $purpose,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticate Employee Credentials
    |--------------------------------------------------------------------------
    */

    public function authenticate(
        string $email,
        #[\SensitiveParameter]
        string $password,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {

        $this->ensureEnabled();

        $email = strtolower(trim($email));

        if (

            $email === ''

            || strlen($email) > 255

            || $password === ''

            || strlen($password) > min(

                72,

                (int) config(
                    'employee_security.password.maximum_bytes',
                    72
                )

            )

            || str_contains($password, "\0")

        ) {

            $this->invalidCredentials();

        }

        $accountKey = $this->accountThrottleKey(
            $email
        );

        $ipKey = $this->ipThrottleKey(
            $ipAddress
        );

        /*
         * Serialize credential attempts for the same
         * account to reduce concurrent rate-limit bypass.
         */

        $lock = Cache::lock(

            'ivision:employee:login:lock:'
                . hash('sha256', $email),

            30

        );

        if (!$lock->get()) {

            abort(

                429,

                'An authentication attempt is already in progress. Please try again shortly.',

                ['Retry-After' => '2']

            );

        }

        try {

            $this->ensureNotRateLimited(

                $accountKey,

                $ipKey

            );

            $candidate = User::query()

                ->where('email', $email)

                ->where('role', 'staff')

                ->first();

            /*
             * Perform a password hash check even when
             * no matching employee account exists.
             */

            $passwordHash = $candidate?->password
                ?? self::DUMMY_HASH;

            $passwordValid = Hash::check(

                $password,

                $passwordHash

            );

            if (!$candidate || !$passwordValid) {

                $this->authenticationFailed(

                    $accountKey,

                    $ipKey

                );

            }

            /*
             * Lock employee records and revalidate
             * account state before issuing a challenge.
             */

            $result = DB::transaction(

                function () use (

                    $candidate,

                    $passwordHash,

                    $email,

                    $ipAddress,

                    $userAgent

                ) {

                    $staff = PlatformStaffProfile::query()

                        ->where(
                            'user_id',
                            $candidate->id
                        )

                        ->lockForUpdate()

                        ->first();

                    if (!$staff) {
                        return null;
                    }

                    $user = User::query()

                        ->lockForUpdate()

                        ->find($candidate->id);

                    if (

                        !$user

                        || strcasecmp(
                            $user->email,
                            $email
                        ) !== 0

                        || !hash_equals(

                            $passwordHash,

                            (string) $user->password

                        )

                        || !$this->isEligible(
                            $user,
                            $staff
                        )

                        || !$this->hasAcceptedInvitation(
                            $user
                        )

                    ) {

                        return null;

                    }

                    $mfa = PlatformEmployeeMfa::query()

                        ->where(
                            'user_id',
                            $user->id
                        )

                        ->lockForUpdate()

                        ->first();

                    $purpose = $this->determineChallengePurpose(

                        $staff,

                        $mfa

                    );

                    if ($purpose === null) {

                        return null;

                    }

                    $this->revokePreviousChallenges(
                        $user->id
                    );

		    /*
|--------------------------------------------------------------------------
| Rotate Unconfirmed MFA Enrolment Secret
|--------------------------------------------------------------------------
|
| A new enrolment challenge must not reuse a secret
| associated with a superseded authentication challenge.
|
*/

if (

    $purpose ===
        PlatformEmployeeAuthChallenge::PURPOSE_MFA_SETUP

    && $mfa

    && !$mfa->isConfirmed()

    && !$mfa->isDisabled()

) {

    $mfa->secret = null;

    $mfa->recovery_codes = null;

    $mfa->last_used_step = null;

    $mfa->last_verified_at = null;

    $mfa->recovery_codes_generated_at = null;

    $mfa->save();

}
                    return $this->createChallenge(

                        $user,

                        $purpose,

                        $ipAddress,

                        $userAgent

                    );

                },

                3

            );

            if ($result === null) {

                $this->authenticationFailed(

                    $accountKey,

                    $ipKey

                );

            }

            /*
             * Clear account password failures.
             *
             * Do not clear the shared IP limiter.
             * Other accounts may have failed from it.
             */

            RateLimiter::clear($accountKey);

            $this->recordSecurityEvent(

                'employee.credentials.verified',

                (int) $candidate->id

            );

            return $result;

        } finally {

            $lock->release();

        }
    }
}