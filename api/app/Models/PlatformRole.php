<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformRole extends Model
{
    protected $table = 'platform_roles';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_ARCHIVED = 'archived';

    public const SCOPE_PLATFORM = 'platform';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'department_id',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_protected' => 'boolean',
        'version' => 'integer',
        'activated_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(
            PlatformDepartment::class,
            'department_id'
        );
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(
            PlatformRolePermission::class,
            'role_id'
        );
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(
            PlatformUserRole::class,
            'role_id'
        );
    }

    public function history(): HasMany
    {
        return $this->hasMany(
            PlatformRoleHistory::class,
            'role_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_ACTIVE
        );
    }

    public function scopeCustom(
        Builder $query
    ): Builder {
        return $query->where(
            'is_system',
            false
        );
    }

    public function scopeSystem(
        Builder $query
    ): Builder {
        return $query->where(
            'is_system',
            true
        );
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isProtected(): bool
    {
        return $this->is_protected || $this->is_system;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }
}