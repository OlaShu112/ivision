<?php

namespace App\Services;

use App\Models\User;
use App\Models\PlatformAdminPermission;

use Illuminate\Auth\Access\AuthorizationException;

class WebsiteTemplatePermissionService
{
    /*
    |--------------------------------------------------------------------------
    | Catalogue Permissions
    |--------------------------------------------------------------------------
    */

    public const VIEW =
        'website_templates.view';

    public const CREATE =
        'website_templates.create';

    public const UPDATE =
        'website_templates.update';

    public const PUBLISH =
        'website_templates.publish';

    public const ARCHIVE =
        'website_templates.archive';

    /*
    |--------------------------------------------------------------------------
    | Version Permissions
    |--------------------------------------------------------------------------
    */

    public const VERSIONS_MANAGE =
        'website_templates.versions.manage';

    public const VERSIONS_PUBLISH =
        'website_templates.versions.publish';

    /*
    |--------------------------------------------------------------------------
    | Pricing Permissions
    |--------------------------------------------------------------------------
    */

    public const PRICING_VIEW =
        'website_templates.pricing.view';

    public const PRICING_MANAGE =
        'website_templates.pricing.manage';

    public const PRICING_ACTIVATE =
        'website_templates.pricing.activate';

    public const PRICING_HISTORY =
        'website_templates.pricing.history';

    /*
    |--------------------------------------------------------------------------
    | Licence Permissions
    |--------------------------------------------------------------------------
    */

    public const LICENSES_VIEW =
        'website_templates.licenses.view';

    public const LICENSES_GRANT =
        'website_templates.licenses.grant';

    public const LICENSES_MANAGE =
        'website_templates.licenses.manage';

    public const LICENSES_REVOKE =
        'website_templates.licenses.revoke';

    public const LICENSES_LEGACY =
        'website_templates.licenses.legacy';

    /*
    |--------------------------------------------------------------------------
    | Purchase Permissions
    |--------------------------------------------------------------------------
    */

    public const PURCHASES_VIEW =
        'website_templates.purchases.view';

    public const PURCHASES_MANAGE =
        'website_templates.purchases.manage';

    public const PURCHASES_RECONCILE =
        'website_templates.purchases.reconcile';

    public const PURCHASES_REFUND =
        'website_templates.purchases.refund';

    /*
    |--------------------------------------------------------------------------
    | Assignment Permissions
    |--------------------------------------------------------------------------
    */

    public const ASSIGNMENTS_VIEW =
        'website_templates.assignments.view';

    /*
    |--------------------------------------------------------------------------
    | Subscription Permissions
    |--------------------------------------------------------------------------
    */

    public const SUBSCRIPTIONS_VIEW =
        'website_templates.subscriptions.view';

    public const SUBSCRIPTIONS_MANAGE =
        'website_templates.subscriptions.manage';

    /*
    |--------------------------------------------------------------------------
    | Configuration Permissions
    |--------------------------------------------------------------------------
    */

    public const CONFIGURATION_VIEW =
        'website_templates.configuration.view';

    public const CONFIGURATION_MANAGE =
        'website_templates.configuration.manage';

    /*
    |--------------------------------------------------------------------------
    | Reporting Permissions
    |--------------------------------------------------------------------------
    */

    public const REPORTS_VIEW =
        'website_templates.reports.view';

    public const REPORTS_EXPORT =
        'website_templates.reports.export';

    /*
    |--------------------------------------------------------------------------
    | Complete Permission Registry
    |--------------------------------------------------------------------------
    */

    public const PERMISSIONS = [

        self::VIEW,
        self::CREATE,
        self::UPDATE,
        self::PUBLISH,
        self::ARCHIVE,

        self::VERSIONS_MANAGE,
        self::VERSIONS_PUBLISH,

        self::PRICING_VIEW,
        self::PRICING_MANAGE,
        self::PRICING_ACTIVATE,
        self::PRICING_HISTORY,

        self::LICENSES_VIEW,
        self::LICENSES_GRANT,
        self::LICENSES_MANAGE,
        self::LICENSES_REVOKE,
        self::LICENSES_LEGACY,

        self::PURCHASES_VIEW,
        self::PURCHASES_MANAGE,
        self::PURCHASES_RECONCILE,
        self::PURCHASES_REFUND,

        self::ASSIGNMENTS_VIEW,

        self::SUBSCRIPTIONS_VIEW,
        self::SUBSCRIPTIONS_MANAGE,

        self::CONFIGURATION_VIEW,
        self::CONFIGURATION_MANAGE,

        self::REPORTS_VIEW,
        self::REPORTS_EXPORT,

    ];

    /*
    |--------------------------------------------------------------------------
    | Permission Group Registry
    |--------------------------------------------------------------------------
    */

    public function groups(): array
    {
        return [

            'catalogue' => [
                self::VIEW,
                self::CREATE,
                self::UPDATE,
                self::PUBLISH,
                self::ARCHIVE,
            ],

            'versions' => [
                self::VERSIONS_MANAGE,
                self::VERSIONS_PUBLISH,
            ],

            'pricing' => [
                self::PRICING_VIEW,
                self::PRICING_MANAGE,
                self::PRICING_ACTIVATE,
                self::PRICING_HISTORY,
            ],

            'licenses' => [
                self::LICENSES_VIEW,
                self::LICENSES_GRANT,
                self::LICENSES_MANAGE,
                self::LICENSES_REVOKE,
                self::LICENSES_LEGACY,
            ],

            'purchases' => [
                self::PURCHASES_VIEW,
                self::PURCHASES_MANAGE,
                self::PURCHASES_RECONCILE,
                self::PURCHASES_REFUND,
            ],

            'assignments' => [
                self::ASSIGNMENTS_VIEW,
            ],

            'subscriptions' => [
                self::SUBSCRIPTIONS_VIEW,
                self::SUBSCRIPTIONS_MANAGE,
            ],

            'configuration' => [
                self::CONFIGURATION_VIEW,
                self::CONFIGURATION_MANAGE,
            ],

            'reports' => [
                self::REPORTS_VIEW,
                self::REPORTS_EXPORT,
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Available Permissions
    |--------------------------------------------------------------------------
    |
    | Only permissions registered in both the service
    | and central configuration are recognised.
    |
    | Missing configuration fails closed.
    |
    */

    public function available(): array
    {
        $configured = config(
            'website_templates.permissions',
            []
        );

        if (!is_array($configured)) {
            return [];
        }

        $available = [];

        foreach (
            $this->groups()
            as $group => $permissions
        ) {
            $configuredGroup =
                $configured[$group] ?? [];

            if (!is_array($configuredGroup)) {
                continue;
            }

            foreach ($permissions as $permission) {
                if (
                    in_array(
                        $permission,
                        $configuredGroup,
                        true
                    )
                ) {
                    $available[] = $permission;
                }
            }
        }

        return array_values(
            array_unique($available)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Registration Verification
    |--------------------------------------------------------------------------
    */

    public function isRegistered(
        string $permission
    ): bool {
        return in_array(
            $permission,
            $this->available(),
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Verification
    |--------------------------------------------------------------------------
    */

    public function isAdministrator(
        User $user
    ): bool {
        return $user->exists
            && $user->getKey() !== null
            && $user->isAdmin();
    }

    /*
    |--------------------------------------------------------------------------
    | Check Individual Permission
    |--------------------------------------------------------------------------
    |
    | Being an administrator does not automatically
    | grant every website template permission.
    |
    | The administrator must have an active
    | permission record in the existing database.
    |
    */

    public function has(
        User $user,
        string $permission
    ): bool {
        if (!$this->isAdministrator($user)) {
            return false;
        }

        if (!$this->isRegistered($permission)) {
            return false;
        }

        return PlatformAdminPermission::query()
            ->forUser($user->id)
            ->active()
            ->where(
                'permission',
                $permission
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Check All Required Permissions
    |--------------------------------------------------------------------------
    */

    public function hasAll(
        User $user,
        array $permissions
    ): bool {
        if (
            !$this->isAdministrator($user)
            || $permissions === []
        ) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (
                !is_string($permission)
                || !$this->has(
                    $user,
                    $permission
                )
            ) {
                return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Any Required Permission
    |--------------------------------------------------------------------------
    */

    public function hasAny(
        User $user,
        array $permissions
    ): bool {
        if (
            !$this->isAdministrator($user)
            || $permissions === []
        ) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (
                is_string($permission)
                && $this->has(
                    $user,
                    $permission
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Individual Permission
    |--------------------------------------------------------------------------
    */

    public function authorize(
        User $user,
        string $permission
    ): void {
        if (!$this->has($user, $permission)) {
            throw new AuthorizationException(
                'You are not authorised to perform this website template operation.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise All Required Permissions
    |--------------------------------------------------------------------------
    */

    public function authorizeAll(
        User $user,
        array $permissions
    ): void {
        if (
            !$this->hasAll(
                $user,
                $permissions
            )
        ) {
            throw new AuthorizationException(
                'You do not have all the required website template permissions.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise Any Required Permission
    |--------------------------------------------------------------------------
    */

    public function authorizeAny(
        User $user,
        array $permissions
    ): void {
        if (
            !$this->hasAny(
                $user,
                $permissions
            )
        ) {
            throw new AuthorizationException(
                'You do not have the required website template permissions.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Administrator Permissions
    |--------------------------------------------------------------------------
    */

    public function permissionsFor(
        User $user
    ): array {
        if (!$this->isAdministrator($user)) {
            return [];
        }

        $available = $this->available();

        if ($available === []) {
            return [];
        }

        return PlatformAdminPermission::query()
            ->forUser($user->id)
            ->active()
            ->whereIn(
                'permission',
                $available
            )
            ->orderBy('permission')
            ->pluck('permission')
            ->unique()
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Grouped Administrator Permissions
    |--------------------------------------------------------------------------
    */

    public function groupedPermissionsFor(
        User $user
    ): array {
        $granted = $this->permissionsFor(
            $user
        );

        $result = [];

        foreach (
            $this->groups()
            as $group => $permissions
        ) {
            $result[$group] = array_values(
                array_intersect(
                    $permissions,
                    $granted
                )
            );
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Labels
    |--------------------------------------------------------------------------
    */

    public function labels(): array
    {
        return [

            self::VIEW =>
                'View website templates',

            self::CREATE =>
                'Create website templates',

            self::UPDATE =>
                'Update website templates',

            self::PUBLISH =>
                'Publish website templates',

            self::ARCHIVE =>
                'Archive website templates',

            self::VERSIONS_MANAGE =>
                'Manage template versions',

            self::VERSIONS_PUBLISH =>
                'Publish template versions',

            self::PRICING_VIEW =>
                'View template pricing',

            self::PRICING_MANAGE =>
                'Manage template pricing',

            self::PRICING_ACTIVATE =>
                'Activate template prices',

            self::PRICING_HISTORY =>
                'View template pricing history',

            self::LICENSES_VIEW =>
                'View template licences',

            self::LICENSES_GRANT =>
                'Grant template licences',

            self::LICENSES_MANAGE =>
                'Manage template licences',

            self::LICENSES_REVOKE =>
                'Revoke template licences',

            self::LICENSES_LEGACY =>
                'Manage legacy template licences',

            self::PURCHASES_VIEW =>
                'View template purchases',

            self::PURCHASES_MANAGE =>
                'Manage template purchases',

            self::PURCHASES_RECONCILE =>
                'Reconcile template purchases',

            self::PURCHASES_REFUND =>
                'Authorise template purchase refunds',

            self::ASSIGNMENTS_VIEW =>
                'View website template assignments',

            self::SUBSCRIPTIONS_VIEW =>
                'View subscription template inclusions',

            self::SUBSCRIPTIONS_MANAGE =>
                'Manage subscription template inclusions',

            self::CONFIGURATION_VIEW =>
                'View template configuration',

            self::CONFIGURATION_MANAGE =>
                'Manage template configuration',

            self::REPORTS_VIEW =>
                'View template reports',

            self::REPORTS_EXPORT =>
                'Export template reports',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Label Lookup
    |--------------------------------------------------------------------------
    */

    public function getLabel(
        string $permission
    ): ?string {
        if (!$this->isRegistered($permission)) {
            return null;
        }

        return $this->labels()[$permission]
            ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Proposed Administrative Profiles
    |--------------------------------------------------------------------------
    |
    | These profiles are permission definitions only.
    |
    | They do not automatically grant access
    | to any existing administrator.
    |
    */

    public function profiles(): array
    {
        $profiles = [

            'template_super_admin' =>
                self::PERMISSIONS,

            'template_catalogue_manager' => [
                self::VIEW,
                self::CREATE,
                self::UPDATE,
                self::PUBLISH,
                self::ARCHIVE,
                self::VERSIONS_MANAGE,
                self::VERSIONS_PUBLISH,
                self::CONFIGURATION_VIEW,
                self::CONFIGURATION_MANAGE,
            ],

            'template_pricing_manager' => [
                self::VIEW,
                self::PRICING_VIEW,
                self::PRICING_MANAGE,
                self::PRICING_ACTIVATE,
                self::PRICING_HISTORY,
            ],

            'template_license_manager' => [
                self::VIEW,
                self::LICENSES_VIEW,
                self::LICENSES_GRANT,
                self::LICENSES_MANAGE,
                self::LICENSES_REVOKE,
                self::ASSIGNMENTS_VIEW,
            ],

            'template_finance_manager' => [
                self::VIEW,
                self::PRICING_VIEW,
                self::PRICING_HISTORY,
                self::PURCHASES_VIEW,
                self::PURCHASES_MANAGE,
                self::PURCHASES_RECONCILE,
                self::REPORTS_VIEW,
                self::REPORTS_EXPORT,
            ],

            'template_subscription_manager' => [
                self::VIEW,
                self::SUBSCRIPTIONS_VIEW,
                self::SUBSCRIPTIONS_MANAGE,
                self::LICENSES_VIEW,
            ],

            'template_support' => [
                self::VIEW,
                self::LICENSES_VIEW,
                self::PURCHASES_VIEW,
                self::ASSIGNMENTS_VIEW,
                self::CONFIGURATION_VIEW,
            ],

            'template_read_only' => [
                self::VIEW,
                self::PRICING_VIEW,
                self::PRICING_HISTORY,
                self::LICENSES_VIEW,
                self::PURCHASES_VIEW,
                self::ASSIGNMENTS_VIEW,
                self::SUBSCRIPTIONS_VIEW,
                self::CONFIGURATION_VIEW,
                self::REPORTS_VIEW,
            ],

        ];

        $available = $this->available();

        foreach (
            $profiles as $profile => $permissions
        ) {
            $profiles[$profile] = array_values(
                array_intersect(
                    $permissions,
                    $available
                )
            );
        }

        return $profiles;
    }

    /*
    |--------------------------------------------------------------------------
    | Profile Permission Lookup
    |--------------------------------------------------------------------------
    */

    public function permissionsForProfile(
        string $profile
    ): array {
        return $this->profiles()[$profile]
            ?? [];
    }

    /*
    |--------------------------------------------------------------------------
    | Sensitive Permissions
    |--------------------------------------------------------------------------
    */

    public function sensitivePermissions(): array
    {
        return [

            self::PUBLISH,

            self::ARCHIVE,

            self::VERSIONS_PUBLISH,

            self::PRICING_MANAGE,

            self::PRICING_ACTIVATE,

            self::LICENSES_GRANT,

            self::LICENSES_REVOKE,

            self::LICENSES_LEGACY,

            self::PURCHASES_MANAGE,

            self::PURCHASES_RECONCILE,

            self::PURCHASES_REFUND,

            self::SUBSCRIPTIONS_MANAGE,

            self::CONFIGURATION_MANAGE,

            self::REPORTS_EXPORT,

        ];
    }

    public function isSensitivePermission(
        string $permission
    ): bool {
        return in_array(
            $permission,
            $this->sensitivePermissions(),
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Registry Details
    |--------------------------------------------------------------------------
    */

    public function getPermissionRegistry(): array
    {
        $registry = [];

        foreach (
            $this->groups()
            as $group => $permissions
        ) {
            foreach ($permissions as $permission) {
                $registry[] = [

                    'permission' =>
                        $permission,

                    'group' =>
                        $group,

                    'label' =>
                        $this->labels()[$permission]
                            ?? $permission,

                    'registered' =>
                        $this->isRegistered(
                            $permission
                        ),

                    'sensitive' =>
                        $this->isSensitivePermission(
                            $permission
                        ),

                ];
            }
        }

        return $registry;
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Access Summary
    |--------------------------------------------------------------------------
    |
    | This method must only be exposed through
    | an appropriately authorised controller.
    |
    */

    public function getAccessSummary(
        User $user
    ): array {
        $permissions = $this->permissionsFor(
            $user
        );

        return [

            'user_id' =>
                $user->id,

            'is_administrator' =>
                $this->isAdministrator(
                    $user
                ),

            'has_website_template_access' =>
                $permissions !== [],

            'permissions' =>
                $permissions,

            'permission_count' =>
                count($permissions),

            'grouped_permissions' =>
                $this->groupedPermissionsFor(
                    $user
                ),

            'capabilities' => [

                'view_templates' =>
                    in_array(
                        self::VIEW,
                        $permissions,
                        true
                    ),

                'manage_templates' =>
                    in_array(
                        self::CREATE,
                        $permissions,
                        true
                    )
                    || in_array(
                        self::UPDATE,
                        $permissions,
                        true
                    ),

                'publish_templates' =>
                    in_array(
                        self::PUBLISH,
                        $permissions,
                        true
                    ),

                'manage_versions' =>
                    in_array(
                        self::VERSIONS_MANAGE,
                        $permissions,
                        true
                    ),

                'manage_pricing' =>
                    in_array(
                        self::PRICING_MANAGE,
                        $permissions,
                        true
                    ),

                'activate_prices' =>
                    in_array(
                        self::PRICING_ACTIVATE,
                        $permissions,
                        true
                    ),

                'grant_licenses' =>
                    in_array(
                        self::LICENSES_GRANT,
                        $permissions,
                        true
                    ),

                'revoke_licenses' =>
                    in_array(
                        self::LICENSES_REVOKE,
                        $permissions,
                        true
                    ),

                'view_purchases' =>
                    in_array(
                        self::PURCHASES_VIEW,
                        $permissions,
                        true
                    ),

                'reconcile_purchases' =>
                    in_array(
                        self::PURCHASES_RECONCILE,
                        $permissions,
                        true
                    ),

                'authorize_refunds' =>
                    in_array(
                        self::PURCHASES_REFUND,
                        $permissions,
                        true
                    ),

                'manage_subscriptions' =>
                    in_array(
                        self::SUBSCRIPTIONS_MANAGE,
                        $permissions,
                        true
                    ),

                'manage_configuration' =>
                    in_array(
                        self::CONFIGURATION_MANAGE,
                        $permissions,
                        true
                    ),

                'view_reports' =>
                    in_array(
                        self::REPORTS_VIEW,
                        $permissions,
                        true
                    ),

                'export_reports' =>
                    in_array(
                        self::REPORTS_EXPORT,
                        $permissions,
                        true
                    ),

            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Consistency
    |--------------------------------------------------------------------------
    */

    public function getConfigurationConsistency(): array
    {
        $available = $this->available();

        $missing = array_values(
            array_diff(
                self::PERMISSIONS,
                $available
            )
        );

        $configured = config(
            'website_templates.permissions',
            []
        );

        $unexpected = [];

        if (is_array($configured)) {
            foreach (
                $configured as $group => $permissions
            ) {
                if (!is_array($permissions)) {
                    continue;
                }

                foreach ($permissions as $permission) {
                    if (
                        is_string($permission)
                        && !in_array(
                            $permission,
                            $this->groups()[$group] ?? [],
                            true
                        )
                    ) {
                        $unexpected[] = $permission;
                    }
                }
            }
        }

        return [

            'expected_permission_count' =>
                count(self::PERMISSIONS),

            'registered_permission_count' =>
                count($available),

            'missing_permissions' =>
                $missing,

            'unexpected_permissions' =>
                array_values(
                    array_unique($unexpected)
                ),

            'configuration_consistent' =>
                $missing === []
                && $unexpected === [],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getIntegrationReadiness(): array
    {
        return [

            'service' =>
                self::class,

            'permission_count' =>
                count(self::PERMISSIONS),

            'permission_groups' =>
                count($this->groups()),

            'administrator_profiles' =>
                count($this->profiles()),

            'existing_permission_model' =>
                PlatformAdminPermission::class,

            'configuration_consistency' =>
                $this->getConfigurationConsistency(),

            'administrator_validation_implemented' =>
                true,

            'individual_permission_checks_implemented' =>
                true,

            'active_permission_checks_implemented' =>
                true,

            'seller_administrative_access_allowed' =>
                false,

            'automatic_permission_grants_enabled' =>
                false,

            'permission_mutations_implemented' =>
                false,

            'permission_seeder_integrated' =>
                false,

            'laravel_gate_integration_complete' =>
                false,

            'permission_audit_integration_complete' =>
                false,

            'administrative_ui_integration_complete' =>
                false,

            'production_ready' =>
                false,

        ];
    }
}
