<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;

class PlatformEmployeeSession extends Model
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Session Model
    |--------------------------------------------------------------------------
    */

    protected $table =
        'platform_employee_sessions';

    /*
    |--------------------------------------------------------------------------
    | Authentication Methods
    |--------------------------------------------------------------------------
    */

    public const METHOD_PASSWORD_TOTP =
        'password_totp';

    public const METHOD_PASSWORD_RECOVERY =
        'password_recovery';

    /*
    |--------------------------------------------------------------------------
    | Session Status
    |--------------------------------------------------------------------------
    */

    public const STATUS_ACTIVE =
        'active';

    public const STATUS_EXPIRED =
        'expired';

    public const STATUS_REVOKED =
        'revoked';

    public const STATUS_INACTIVE =
        'inactive';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment Protection
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'mfa_verified_at' =>
                'datetime',

            'authenticated_at' =>
                'datetime',

            'last_activity_at' =>
                'datetime',

            'expires_at' =>
                'datetime',

            'revoked_at' =>
                'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(

            PersonalAccessToken::class,

            'personal_access_token_id'

        );
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(

            User::class,

            'revoked_by'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Session Inactivity Configuration
    |--------------------------------------------------------------------------
    */

    public static function inactivityMinutes(): int
    {
        return max(

            1,

            (int) config(
                'employee_security.sessions.inactivity_minutes',
                30
            )

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(
        Builder $query
    ): Builder {

        return $query

            ->whereNull('revoked_at')

            ->whereNotNull(
                'personal_access_token_id'
            )

            ->whereNotNull('mfa_verified_at')

            ->where('expires_at', '>', now())

            ->where(

                'last_activity_at',

                '>',

                now()->subMinutes(
                    self::inactivityMinutes()
                )

            )

            ->whereHas(
                'user',
                fn (Builder $query) =>
                    $query->where('role', 'staff')
            )

            ->whereHas(
                'token',
                function (Builder $query) {

                    $query->where(
                        function (Builder $query) {

                            $query

                                ->whereNull(
                                    'expires_at'
                                )

                                ->orWhere(

                                    'expires_at',

                                    '>',

                                    now()

                                );
                        }
                    );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Session Status Checks
    |--------------------------------------------------------------------------
    */

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null

            || $this->expires_at
                ->lessThanOrEqualTo(now());
    }

    public function isInactive(): bool
    {
        return $this->last_activity_at === null

            || $this->last_activity_at
                ->lessThanOrEqualTo(

                    now()->subMinutes(
                        self::inactivityMinutes()
                    )

                );
    }

    public function isActive(): bool
    {
        if (

            $this->isRevoked()

            || $this->isExpired()

            || $this->isInactive()

            || $this->personal_access_token_id === null

            || $this->mfa_verified_at === null

        ) {

            return false;

        }

        $token = $this->token()
            ->first();

        $user = $this->user()
            ->first();

        if (

            !$token

            || !$user

            || $user->role !== 'staff'

            || (int) $token->tokenable_id !==
                (int) $user->id

            || $token->tokenable_type !==
                $user->getMorphClass()

        ) {

            return false;

        }

        return $token->expires_at === null

            || $token->expires_at->isFuture();
    }

    /*
    |--------------------------------------------------------------------------
    | Display Status
    |--------------------------------------------------------------------------
    */

    public function sessionStatus(): string
    {
        if ($this->isRevoked()) {

            return self::STATUS_REVOKED;

        }

        if ($this->isExpired()) {

            return self::STATUS_EXPIRED;

        }

        if (!$this->isActive()) {

            return self::STATUS_INACTIVE;

        }

        return self::STATUS_ACTIVE;
    }
}