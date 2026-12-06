<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformStaffProfile;
use App\Models\PlatformEmployeeMfa;
use App\Models\PlatformEmployeeAuthChallenge;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

use PragmaRX\Google2FA\Google2FA;

class EmployeeMfaService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Multi-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Responsibilities:
    |
    | - Authenticator enrolment
    | - Encrypted MFA secret storage
    | - Local QR code generation
    | - TOTP verification
    | - Authentication replay prevention
    | - Single-use recovery codes
    | - Authentication challenge consumption
    |
    */

    public function __construct(
        private readonly EmployeeAuthenticationService $authentication,
        private readonly EmployeeSessionService $sessions
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Invalid Authentication Challenge
    |--------------------------------------------------------------------------
    */

    private function invalidChallenge(): never
    {
        abort(
            422,
            'Your authentication challenge is invalid or has expired. Please sign in again.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticator Configuration
    |--------------------------------------------------------------------------
    */

    private function authenticator(): Google2FA
    {
        $authenticator = new Google2FA();

        $authenticator->setOneTimePasswordLength(6);

        $authenticator->setKeyRegeneration(30);

        $authenticator->setWindow(1);

        return $authenticator;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Authentication Challenge
    |--------------------------------------------------------------------------
    */

    private function findChallenge(
        #[\SensitiveParameter]
        string $token
    ): PlatformEmployeeAuthChallenge {

        $this->authentication->ensureEnabled();

        if (
            !preg_match(
                '/\A[a-f0-9]{64,128}\z/',
                $token
            )
        ) {
            $this->invalidChallenge();
        }

        $challenge = PlatformEmployeeAuthChallenge::query()

            ->where(
                'token_hash',
                hash('sha256', $token)
            )

            ->first();

        if (!$challenge || !$challenge->isUsable()) {

            $this->invalidChallenge();

        }

        return $challenge;
    }

    /*
    |--------------------------------------------------------------------------
    | Lock and Revalidate Employee Authentication
    |--------------------------------------------------------------------------
    |
    | This method must only be called inside a database transaction.
    |
    */

    private function lockContext(
        PlatformEmployeeAuthChallenge $original,
        #[\SensitiveParameter]
        string $token,
        string $purpose
    ): array {

        $this->authentication->ensureEnabled();

        $staff = PlatformStaffProfile::query()

            ->where(
                'user_id',
                $original->user_id
            )

            ->lockForUpdate()

            ->first();

        $user = User::query()

            ->lockForUpdate()

            ->find(
                $original->user_id
            );

        if (

            !$staff

            || !$user

            || !$this->authentication->isEligible(
                $user,
                $staff
            )

            || !$this->authentication->hasAcceptedInvitation(
                $user
            )

        ) {

            $this->invalidChallenge();

        }

        /*
         * Maintain the same lock ordering used by
         * EmployeeAuthenticationService.
         */

        $mfa = PlatformEmployeeMfa::query()

            ->where(
                'user_id',
                $user->id
            )

            ->lockForUpdate()

            ->first();

        $challenge = PlatformEmployeeAuthChallenge::query()

            ->lockForUpdate()

            ->find(
                $original->id
            );

        if (

            !$challenge

            || !$challenge->isUsable()

            || $challenge->purpose !== $purpose

            || (int) $challenge->user_id !==
                (int) $user->id

            || !hash_equals(

                $challenge->token_hash,

                hash('sha256', $token)

            )

        ) {

            $this->invalidChallenge();

        }

        return [

            'user' => $user,

            'staff' => $staff,

            'mfa' => $mfa,

            'challenge' => $challenge,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate MFA Enrolment Eligibility
    |--------------------------------------------------------------------------
    */

    private function ensureCanEnrol(
        PlatformStaffProfile $staff,
        ?PlatformEmployeeMfa $mfa
    ): void {

        abort_unless(

            $staff->status ===
                PlatformStaffProfile::STATUS_INVITED

            && (

                !$mfa

                || (

                    !$mfa->isConfirmed()

                    && !$mfa->isDisabled()

                    && $mfa->method ===
                        PlatformEmployeeMfa::METHOD_TOTP

                )

            ),

            403,

            'Authenticator enrolment is unavailable. Please contact your administrator.'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | MFA Account Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Independent from the password login rate limiter.
    |
    | Creating a new authentication challenge does not
    | reset this account-level MFA attempt allowance.
    |
    */

    private function mfaThrottleKey(
        int $userId
    ): string {

        return 'ivision:employee:mfa:'
            . $userId;
    }

    private function ensureNotRateLimited(
        int $userId
    ): void {

        $key = $this->mfaThrottleKey(
            $userId
        );

        if (
            !RateLimiter::tooManyAttempts(
                $key,
                5
            )
        ) {
            return;
        }

        $seconds = max(

            1,

            RateLimiter::availableIn($key)

        );

        abort(

            429,

            "Too many security verification attempts. Please try again in {$seconds} seconds.",

            [
                'Retry-After' => (string) $seconds,
            ]

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Authenticator QR Code
    |--------------------------------------------------------------------------
    */

    private function generateQrCode(
        #[\SensitiveParameter]
        string $provisioningUri
    ): string {

        $renderer = new ImageRenderer(

            new RendererStyle(280),

            new SvgImageBackEnd()

        );

        $writer = new Writer(
            $renderer
        );

        return 'data:image/svg+xml;base64,'
            . base64_encode(

                $writer->writeString(
                    $provisioningUri
                )

            );
    }

    /*
    |--------------------------------------------------------------------------
    | Begin Authenticator Enrolment
    |--------------------------------------------------------------------------
    */

    public function beginSetup(
        #[\SensitiveParameter]
        string $token
    ): array {

        $original = $this->findChallenge(
            $token
        );

        return DB::transaction(

            function () use (
                $original,
                $token
            ) {

                $context = $this->lockContext(

                    $original,

                    $token,

                    PlatformEmployeeAuthChallenge::PURPOSE_MFA_SETUP

                );

                $user = $context['user'];

                $staff = $context['staff'];

                $mfa = $context['mfa'];

                $challenge = $context['challenge'];

                $this->ensureNotRateLimited(
                    $user->id
                );

                $this->ensureCanEnrol(
                    $staff,
                    $mfa
                );

                $authenticator = $this->authenticator();

                if (!$mfa) {

                    $mfa = new PlatformEmployeeMfa();

                    $mfa->user_id = $user->id;

                    $mfa->method =
                        PlatformEmployeeMfa::METHOD_TOTP;

                }

                /*
                 * Preserve an existing unconfirmed secret
                 * when the setup screen is reopened.
                 */

                if (empty($mfa->secret)) {

                    $mfa->secret =
                        $authenticator->generateSecretKey(32);

                    $mfa->save();

                }

                $issuer = (string) config(

                    'employee_security.mfa.issuer',

                    'IVISION'

                );

                $provisioningUri =
                    $authenticator->getQRCodeUrl(

                        $issuer,

                        $user->email,

                        $mfa->secret

                    );

                return [

                    'authenticated' => false,

                    'mfa_confirmed' => false,

                    'issuer' => $issuer,

                    'account' => $user->email,

                    'manual_setup_key' =>
                        $mfa->secret,

                    'qr_code' =>
                        $this->generateQrCode(
                            $provisioningUri
                        ),

                    'digits' => 6,

                    'period_seconds' => 30,

                    'algorithm' => 'SHA1',

                    'expires_at' =>
                        $challenge->expires_at
                            ->toIso8601String(),

                ];

            },

            3

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verify TOTP Code and Prevent Replay
    |--------------------------------------------------------------------------
    */

    private function verifyTotp(
        PlatformEmployeeMfa $mfa,
        #[\SensitiveParameter]
        string $code
    ): int|false {

        if (

            !preg_match(
                '/\A[0-9]{6}\z/',
                $code
            )

            || empty($mfa->secret)

            || $mfa->isDisabled()

        ) {

            return false;

        }

        $authenticator = $this->authenticator();

        /*
         * verifyKeyNewer returns the matching time step
         * only when it is newer than the previously
         * accepted authentication time step.
         */

        $step = $authenticator->verifyKeyNewer(

            $mfa->secret,

            $code,

            (int) ($mfa->last_used_step ?? 0),

            1

        );

        if (

            $step === false

            || !is_int($step)

            || $step <=
                (int) ($mfa->last_used_step ?? 0)

        ) {

            return false;

        }

        return $step;
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Emergency Recovery Codes
    |--------------------------------------------------------------------------
    |
    | Only password hashes are stored in the database.
    | Plain recovery codes are returned once.
    |
    */

    private function generateRecoveryCodes(): array
    {
        $plainCodes = [];

        $hashedCodes = [];

        $count = max(

            1,

            min(

                10,

                (int) config(
                    'employee_security.mfa.recovery_code_count',
                    10
                )

            )

        );

        for ($index = 0; $index < $count; $index++) {

            $random = strtoupper(

                bin2hex(
                    random_bytes(10)
                )

            );

            $code = implode(

                '-',

                str_split($random, 5)

            );

            $plainCodes[] = $code;

            $hashedCodes[] = Hash::make(
                $code
            );

        }

        return [

            'plain' => $plainCodes,

            'hashed' => $hashedCodes,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Consume Single-Use Recovery Code
    |--------------------------------------------------------------------------
    */

    private function consumeRecoveryCode(
        PlatformEmployeeMfa $mfa,
        #[\SensitiveParameter]
        string $code
    ): bool {

        $normalised = strtoupper(

            str_replace(
                '-',
                '',
                trim($code)
            )

        );

        if (
            !preg_match(
                '/\A[A-F0-9]{20}\z/',
                $normalised
            )
        ) {

            return false;

        }

        $formatted = implode(

            '-',

            str_split(
                $normalised,
                5
            )

        );

        $storedCodes = $mfa->recovery_codes ?? [];

        foreach ($storedCodes as $index => $hash) {

            if (!is_string($hash)) {

                continue;

            }

            if (
                Hash::check(
                    $formatted,
                    $hash
                )
            ) {

                unset(
                    $storedCodes[$index]
                );

                $mfa->recovery_codes =
                    array_values($storedCodes);

                return true;

            }

        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Record Failed MFA Verification
    |--------------------------------------------------------------------------
    |
    | Do not throw an exception inside the transaction
    | after updating the attempt counter. Otherwise,
    | the database update could be rolled back.
    |
    */

    private function recordFailure(
        PlatformEmployeeAuthChallenge $challenge
    ): array {

        $challenge->attempts =
            $challenge->attempts + 1;

        if (
            $challenge->attempts >=
                $challenge->max_attempts
        ) {

            $challenge->revoked_at = now();

            $challenge->revocation_reason =
                'Maximum MFA verification attempts exceeded.';

        }

        $challenge->save();

        RateLimiter::hit(

            $this->mfaThrottleKey(
                $challenge->user_id
            ),

            300

        );

        return [

            'verified' => false,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Consume Authentication Challenge
    |--------------------------------------------------------------------------
    */

    private function consumeChallenge(
        PlatformEmployeeAuthChallenge $challenge
    ): void {

        $challenge->consumed_at = now();

        $challenge->save();

    }

    /*
    |--------------------------------------------------------------------------
    | Confirm Authenticator Enrolment
    |--------------------------------------------------------------------------
    */

    public function confirmSetup(
        #[\SensitiveParameter]
        string $token,
        #[\SensitiveParameter]
        string $code
    ): array {

        $original = $this->findChallenge(
            $token
        );

        $result = DB::transaction(

            function () use (

                $original,

                $token,

                $code

            ) {

                $context = $this->lockContext(

                    $original,

                    $token,

                    PlatformEmployeeAuthChallenge::PURPOSE_MFA_SETUP

                );

                $user = $context['user'];

                $staff = $context['staff'];

                $mfa = $context['mfa'];

                $challenge = $context['challenge'];

                $this->ensureNotRateLimited(
                    $user->id
                );

                $this->ensureCanEnrol(
                    $staff,
                    $mfa
                );

                if (!$mfa || empty($mfa->secret)) {

                    $this->invalidChallenge();

                }

                $step = $this->verifyTotp(

                    $mfa,

                    $code

                );

                if ($step === false) {

                    return $this->recordFailure(
                        $challenge
                    );

                }

                $recoveryCodes =
                    $this->generateRecoveryCodes();

                $mfa->confirmed_at = now();

                $mfa->last_verified_at = now();

                $mfa->last_used_step = $step;

                $mfa->recovery_codes =
                    $recoveryCodes['hashed'];

                $mfa->recovery_codes_generated_at =
                    now();

                $mfa->save();

                $this->consumeChallenge(
                    $challenge
                );

                /*
                 * Employee activation and access token
                 * issuance are intentionally deferred.
                 */

                return [

                    'verified' => true,

                    'authenticated' => false,

                    'mfa_confirmed' => true,

                    'recovery_codes' =>
                        $recoveryCodes['plain'],

                    'employee_status' =>
                        $staff->status,

                    'next_step' =>
                        'employee_login',

                ];

            },

            3

        );

        return $this->completeVerification(

            $original->user_id,

            $result,

            'employee.mfa.enrolled'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Existing Employee MFA
    |--------------------------------------------------------------------------
    */

    public function verify(
        #[\SensitiveParameter]
        string $token,
        #[\SensitiveParameter]
        string $code,
        string $method = 'totp'
    ): array {

        abort_unless(

            in_array(

                $method,

                ['totp', 'recovery'],

                true

            ),

            422,

            'The selected verification method is invalid.'

        );

        $original = $this->findChallenge(
            $token
        );

        $result = DB::transaction(

            function () use (

                $original,

                $token,

                $code,

                $method

            ) {

                $context = $this->lockContext(

                    $original,

                    $token,

                    PlatformEmployeeAuthChallenge::PURPOSE_MFA_VERIFY

                );

                $user = $context['user'];

                $mfa = $context['mfa'];

                $challenge = $context['challenge'];

                $this->ensureNotRateLimited(
                    $user->id
                );

                if (!$mfa || !$mfa->isEnabled()) {

                    $this->invalidChallenge();

                }

                if ($method === 'recovery') {

                    $valid = $this->consumeRecoveryCode(

                        $mfa,

                        $code

                    );

                    if (!$valid) {

                        return $this->recordFailure(
                            $challenge
                        );

                    }

                } else {

                    $step = $this->verifyTotp(

                        $mfa,

                        $code

                    );

                    if ($step === false) {

                        return $this->recordFailure(
                            $challenge
                        );

                    }

                    $mfa->last_used_step = $step;

                }

                $mfa->last_verified_at = now();

                $mfa->save();

                /*
                |--------------------------------------------------------------------------
                | Create Authenticated Employee Session
                |--------------------------------------------------------------------------
                |
                | Session creation and challenge consumption must
                | occur within the same MFA verification transaction.
                |
                */

                $session = $this->sessions->issueAfterVerification(

                    $user,

                    $context['staff'],

                    $mfa,

                    $challenge,

                    $method,

                    $challenge->ip_address,

                    $challenge->user_agent

                );

                return array_merge(

                    $session,

                    [

                        'verified' => true,

                        'mfa_confirmed' => true,

                        'verification_method' => $method,

                        'remaining_recovery_codes' =>
                            $mfa->remainingRecoveryCodes(),

                    ]

                );

            },

            3

        );

        return $this->completeVerification(

            $original->user_id,

            $result,

            $method === 'recovery'

                ? 'employee.mfa.recovery_code_used'

                : 'employee.mfa.verified'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Complete Verification Result
    |--------------------------------------------------------------------------
    */

    private function completeVerification(
        int $userId,
        array $result,
        string $event
    ): array {

        if (!$result['verified']) {

            Log::warning(

                'IVISION employee MFA verification failed.',

                [
                    'employee_user_id' => $userId,
                ]

            );

            abort(

                422,

                'The security code is invalid, expired or has already been used.'

            );

        }

        RateLimiter::clear(

            $this->mfaThrottleKey(
                $userId
            )

        );

        Log::notice(

            'IVISION employee security event.',

            [

                'event' => $event,

                'employee_user_id' => $userId,

                'occurred_at' =>
                    now()->toIso8601String(),

            ]

        );

        return $result;
    }
}