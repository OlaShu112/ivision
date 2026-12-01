<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformRolePermission extends Model
{
    protected $table = 'platform_role_permissions';

    protected $guarded = ['*'];

    protected $casts = [
        'granted_at' => 'datetime',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            PlatformRole::class,
            'role_id'
        );
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'granted_by'
        );
    }
}