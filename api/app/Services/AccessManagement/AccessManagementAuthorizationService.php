<?php

namespace App\Services\AccessManagement;

use App\Models\User;

class AccessManagementAuthorizationService
{
    public function __construct(

        private readonly SuperAdministratorService $superAdministrators,

        private readonly PermissionRegistryService $registry

    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Access Management Administrative Abilities
    |--------------------------------------------------------------------------
    */

    public const ABILITIES = [

        'platform.access.overview.view',

        'platform.access.permissions.view',

        'platform.access.roles.view',

        'platform.access.roles.create',

        'platform.access.roles.update',

        'platform.access.roles.duplicate',

        'platform.access.roles.activate',

        'platform.access.roles.deactivate',

        'platform.access.roles.archive',

        'platform.access.roles.view-history',

        'platform.access.roles.view-impact',

        'platform.access.roles.assign-permissions',

        'platform.access.roles.revoke-permissions',

        'platform.access.users.view',

        'platform.access.users.create',

        'platform.access.users.update',

        'platform.access.users.activate',

        'platform.access.users.suspend',

        'platform.access.users.archive',

        'platform.access.users.assign-roles',

        'platform.access.users.revoke-roles',

        'platform.access.users.reset-password',

        'platform.access.users.revoke-sessions',

        'platform.access.departments.view',

        'platform.access.departments.create',

        'platform.access.departments.update',

        'platform.access.departments.archive',

        'platform.access.invitations.view',

        'platform.access.invitations.create',

        'platform.access.invitations.resend',

        'platform.access.invitations.revoke',

        'platform.access.sessions.view',

        'platform.access.sessions.revoke',

        'platform.access.audit.view',

        'platform.access.reviews.view',

        'platform.access.reviews.create',

        'platform.access.reviews.complete',

    ];

    /*
    |--------------------------------------------------------------------------
    | Check Administrative Ability
    |--------------------------------------------------------------------------
    */

    public function allows(

        User $user,

        string $ability

    ): bool {

        if (!in_array(
            $ability,
            self::ABILITIES,
            true
        )) {

            return false;
        }

        return $this->superAdministrators
            ->canManageAccess($user);
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Permission Assignment
    |--------------------------------------------------------------------------
    */

    public function canAssignPermissions(

        User $user,

        array $permissions

    ): bool {

        if (!$this->allows(

            $user,

            'platform.access.roles.assign-permissions'

        )) {

            return false;
        }

        foreach ($permissions as $permission) {

            if (!is_string($permission)) {

                return false;
            }

            if (!$this->registry->exists($permission)) {

                return false;
            }

            if (!$this->registry->isAssignable($permission)) {

                return false;
            }
        }

        return true;
    }
}