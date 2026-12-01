<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformRole;
use App\Models\PlatformRoleHistory;
use App\Models\PlatformUserRole;

use Illuminate\Support\Facades\DB;
use LogicException;

class RoleHistoryService
{
    /*
    |--------------------------------------------------------------------------
    | Record Role History
    |--------------------------------------------------------------------------
    */

    public function record(
        PlatformRole $role,
        User $administrator,
        string $action,
        ?array $before,
        ?array $after,
        string $reason,
        int $affectedUsers = 0
    ): PlatformRoleHistory {

        if (DB::transactionLevel() < 1) {

            throw new LogicException(
                'Role history must be recorded within a database transaction.'
            );
        }

        if (trim($reason) === '') {

            throw new LogicException(
                'A role change reason is required.'
            );
        }

        $history = new PlatformRoleHistory();

        $history->role_id =
            $role->id;

        $history->administrator_id =
            $administrator->id;

        $history->action =
            $action;

        $history->role_version =
            $role->version;

        $history->before =
            $before;

        $history->after =
            $after;

        $history->reason =
            $reason;

        $history->affected_users =
            $affectedUsers;

        $history->created_at =
            now();

        if (!$history->save()) {

            throw new LogicException(
                'Unable to record role history.'
            );
        }

        return $history;
    }

    /*
    |--------------------------------------------------------------------------
    | Role Configuration Snapshot
    |--------------------------------------------------------------------------
    */

    public function snapshot(
        PlatformRole $role
    ): array {

        return [

            'id' =>
                $role->id,

            'name' =>
                $role->name,

            'slug' =>
                $role->slug,

            'description' =>
                $role->description,

            'scope' =>
                $role->scope,

            'department_id' =>
                $role->department_id,

            'status' =>
                $role->status,

            'is_system' =>
                $role->is_system,

            'is_protected' =>
                $role->is_protected,

            'version' =>
                $role->version,

            'permissions' =>
                $role->permissions()
                    ->orderBy('permission')
                    ->pluck('permission')
                    ->all(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Calculate Assigned User Impact
    |--------------------------------------------------------------------------
    */

    public function affectedUsers(
        PlatformRole $role
    ): int {

        return PlatformUserRole::query()
            ->where('role_id', $role->id)
            ->whereNull('revoked_at')
            ->where('assigned_at', '<=', now())
            ->where(function ($query) {

                $query
                    ->whereNull('expires_at')
                    ->orWhere(
                        'expires_at',
                        '>',
                        now()
                    );
            })
            ->distinct()
            ->count('user_id');
    }
}