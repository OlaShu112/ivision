<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformEmployeeMfa extends Model
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee MFA Model
    |--------------------------------------------------------------------------
    */

    protected $table = 'platform_employee_mfa';

    public const METHOD_TOTP = 'totp';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment Protection
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    /*
    |--------------------------------------------------------------------------
    | Sensitive Attributes
    |--------------------------------------------------------------------------
    */

    protected $hidden = [

        'secret',

        'recovery_codes',

        'last_used_step',

    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'secret' =>
                'encrypted',

            'recovery_codes' =>
                'array',

            'last_used_step' =>
                'integer',

            'confirmed_at' =>
                'datetime',

            'last_verified_at' =>
                'datetime',

            'recovery_codes_generated_at' =>
                'datetime',

            'disabled_at' =>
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

    public function disabler(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'disabled_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeEnabled(
        Builder $query
    ): Builder {

        return $query

            ->whereNotNull('secret')

            ->whereNotNull('confirmed_at')

            ->whereNull('disabled_at');
    }

    /*
    |--------------------------------------------------------------------------
    | MFA Status
    |--------------------------------------------------------------------------
    */

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    public function isEnabled(): bool
    {
        return $this->isConfirmed()

            && !$this->isDisabled()

            && !empty($this->secret)

            && $this->method === self::METHOD_TOTP;
    }

    public function requiresSetup(): bool
    {
        return !$this->isEnabled();
    }

    /*
    |--------------------------------------------------------------------------
    | Recovery Code Information
    |--------------------------------------------------------------------------
    */

    public function remainingRecoveryCodes(): int
    {
        return count(
            $this->recovery_codes ?? []
        );
    }
}