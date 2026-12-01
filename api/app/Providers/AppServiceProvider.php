<?php

namespace App\Providers;

use App\Models\User;

use App\Services\WebsiteTemplatePermissionService;

use App\Services\AccessManagement\PermissionRegistryService;
use App\Services\AccessManagement\SuperAdministratorService;
use App\Services\AccessManagement\AccessManagementAuthorizationService;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //

        /*
        |--------------------------------------------------------------------------
        | Website Template Permission Service
        |--------------------------------------------------------------------------
        */

        $this->app->singleton(
            WebsiteTemplatePermissionService::class
        );

        /*
        |--------------------------------------------------------------------------
        | Access Management Services
        |--------------------------------------------------------------------------
        */

        $this->app->singleton(
            PermissionRegistryService::class
        );

        $this->app->singleton(
            SuperAdministratorService::class
        );

        $this->app->singleton(
            AccessManagementAuthorizationService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //

        /*
        |--------------------------------------------------------------------------
        | Website Template Administrative Gates
        |--------------------------------------------------------------------------
        */

        $this->registerWebsiteTemplateGates();

        /*
        |--------------------------------------------------------------------------
        | Access Management Administrative Gates
        |--------------------------------------------------------------------------
        */

        $this->registerAccessManagementGates();
    }

    /*
    |--------------------------------------------------------------------------
    | Register Website Template Gates
    |--------------------------------------------------------------------------
    |
    | Registers the administrative permissions required by the IVISION
    | website template management system.
    |
    | Permission decisions are delegated to the existing administrative
    | permission infrastructure through WebsiteTemplatePermissionService.
    |
    | Registering a Gate does not grant permission to any user.
    |
    | Existing platform permissions and seller permissions remain unchanged.
    |
    */

    protected function registerWebsiteTemplateGates(): void
    {
        foreach (
            WebsiteTemplatePermissionService::PERMISSIONS
            as $permission
        ) {
            Gate::define(
                $permission,
                function (User $user) use ($permission): bool {
                    return app(
                        WebsiteTemplatePermissionService::class
                    )->has(
                        $user,
                        $permission
                    );
                }
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Register Access Management Gates
    |--------------------------------------------------------------------------
    |
    | Access Management administration is restricted to explicitly
    | authorised Super Administrators.
    |
    | Existing administrator, seller and customer permissions
    | remain unchanged.
    |
    */

    protected function registerAccessManagementGates(): void
    {
        foreach (
            AccessManagementAuthorizationService::ABILITIES
            as $ability
        ) {

            if (
                $ability ===
                'platform.access.roles.assign-permissions'
            ) {

                Gate::define(

                    $ability,

                    function (
                        User $user,
                        array $permissions = []
                    ): bool {

                        return app(
                            AccessManagementAuthorizationService::class
                        )->canAssignPermissions(

                            $user,

                            $permissions

                        );
                    }
                );

                continue;
            }

            Gate::define(

                $ability,

                function (
                    User $user
                ) use ($ability): bool {

                    return app(
                        AccessManagementAuthorizationService::class
                    )->allows(

                        $user,

                        $ability

                    );
                }
            );
        }
    }
}