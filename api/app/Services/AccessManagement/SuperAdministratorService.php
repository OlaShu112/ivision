<?php

namespace App\Services\AccessManagement;

use App\Models\User;

class SuperAdministratorService
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Super Administrator Authorisation
    |--------------------------------------------------------------------------
    */

    public function isSuperAdministrator(
        User $user
    ): bool {

        if (!$user->exists) {
            return false;
        }

        if (!$user->isAdmin()) {
            return false;
        }

        $administratorIds = array_map(
            'intval',
            config(
                'platform_administration.super_administrator_ids',
                []
            )
        );

        return in_array(
            (int) $user->id,
            $administratorIds,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Super Administrator
    |--------------------------------------------------------------------------
    */

    public function authorize(
        User $user
    ): void {

        abort_unless(

            $this->isSuperAdministrator($user),

            403,

            'Super Administrator access is required.'

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Access Management
    |--------------------------------------------------------------------------
    */

    public function canManageAccess(
        User $user
    ): bool {

        return config(
            'access_management.enabled',
            false
        )
        && $this->isSuperAdministrator($user);
    }
}