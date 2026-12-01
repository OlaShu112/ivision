<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformEmployeeAuthChallenge extends Model
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication Challenge
    |--------------------------------------------------------------------------
    */

    protected $table =
        'platform_employee_auth_challenges';

    /*
    |--------------------------------------------------------------------------
    | Challenge Purposes
    |--------------------------------------------------------------------------
    */

    public const PURPOSE_MFA_SETUP =
        'mfa_setup';

    public const PURPOSE_MFA_VERIFY =
        'mfa_verify';

    public const PURPOSES = [

        self::PURPOSE_MFA_SETUP,

        self::PURPOSE_MFA_VERIFY,

    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment Protection
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    protected $hidden = [

        'token_hash',

    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'attempts' =>
                'integer',

            'max_attempts' =>
                'integer',

            'expires_at' =>
                'datetime',

            'consumed_at' =>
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

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeUsable(
        Builder $query
    ): Builder {

        return $query

            ->whereNull('consumed_at')

            ->whereNull('revoked_at')

            ->where('expires_at', '>', now())

            ->whereColumn(
                'attempts',
                '<',
                'max_attempts'
            )

            ->whereIn(
                'purpose',
                self::PURPOSES
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Challenge Status
    |--------------------------------------------------------------------------
    */

    public function isExpired(): bool
    {
        return $this->expires_at === null

            || $this->expires_at
                ->lessThanOrEqualTo(now());
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function hasExceededAttempts(): bool
    {
        return $this->attempts >=
            $this->max_attempts;
    }

    public function isUsable(): bool
    {
        return !$this->isExpired()

            && !$this->isConsumed()

            && !$this->isRevoked()

            && !$this->hasExceededAttempts()

            && in_array(
                $this->purpose,
                self::PURPOSES,
                true
            );
    }

    public function remainingAttempts(): int
    {
        return max(

            0,

            $this->max_attempts
                - $this->attempts

        );
    }
}