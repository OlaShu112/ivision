<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PlatformRoleHistory extends Model
{
    protected $table = 'platform_role_histories';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
        'role_version' => 'integer',
        'affected_users' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Platform role history cannot be modified.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Platform role history cannot be deleted.'
            );
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            PlatformRole::class,
            'role_id'
        );
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'administrator_id'
        );
    }
}