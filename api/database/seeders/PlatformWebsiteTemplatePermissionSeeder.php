<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PlatformAdminPermission;

use App\Services\WebsiteTemplatePermissionService;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

use RuntimeException;

class PlatformWebsiteTemplatePermissionSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Website Template Permission Seeder
    |--------------------------------------------------------------------------
    |
    | Provides controlled provisioning of website template permissions
    | using the existing platform administrative permission infrastructure.
    |
    | Existing permissions are preserved.
    | Existing expired permissions are not automatically renewed.
    | Seller and customer accounts cannot receive these permissions.
    |
    */

    private const PERMISSION_PREFIX =
        'website_templates.';

    /*
    |--------------------------------------------------------------------------
    | Execute Seeder
    |--------------------------------------------------------------------------
    */

    public function run(): void
    {
        $service = app(
            WebsiteTemplatePermissionService::class
        );

        $this->ensureConfigurationIsValid(
            $service
        );

        $administratorId =
            $this->getAdministratorId();

        $grantorId =
            $this->getGrantorId();

        $profile =
            $this->getRequestedProfile();

        $permissions =
            $this->getProfilePermissions(
                $service,
                $profile
            );

        $this->ensureExecutionIsAllowed();

        $administrator =
            $this->requireAdministrator(
                $administratorId,
                $service
            );

        $grantor =
            $this->requireAdministrator(
                $grantorId,
                $service
            );

        $this->displayProvisioningSummary(
            $administrator,
            $grantor,
            $profile,
            $permissions
        );

        if (!$this->confirmProvisioning()) {
            $this->command?->warn(
                'Permission provisioning cancelled. No records were changed.'
            );

            return;
        }

        $result = DB::transaction(
            function () use (
                $administratorId,
                $grantorId,
                $permissions,
                $service
            ) {
                $users = User::query()
                    ->whereIn(
                        'id',
                        array_unique([
                            $administratorId,
                            $grantorId,
                        ])
                    )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $administrator =
                    $users->get($administratorId);

                $grantor =
                    $users->get($grantorId);

                if (
                    !$administrator
                    || !$service->isAdministrator(
                        $administrator
                    )
                ) {
                    throw new RuntimeException(
                        'The selected administrator is no longer eligible.'
                    );
                }

                if (
                    !$grantor
                    || !$service->isAdministrator(
                        $grantor
                    )
                ) {
                    throw new RuntimeException(
                        'The selected granting administrator is no longer eligible.'
                    );
                }

                return $this->provisionPermissions(
                    $administrator,
                    $grantor,
                    $permissions,
                    $service
                );
            },
            3
        );

        $this->displayResults(
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureConfigurationIsValid(
        WebsiteTemplatePermissionService $service
    ): void {
        $consistency =
            $service->getConfigurationConsistency();

        if (
            !($consistency[
                'configuration_consistent'
            ] ?? false)
        ) {
            throw new RuntimeException(
                'Website template permission configuration is inconsistent.'
            );
        }

        if ($service->available() === []) {
            throw new RuntimeException(
                'No website template permissions are registered.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Explicit Administrator Selection
    |--------------------------------------------------------------------------
    */

    protected function getAdministratorId(): int
    {
        return $this->requirePositiveInteger(
            'IVISION_TEMPLATE_ADMIN_ID'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Explicit Grantor Selection
    |--------------------------------------------------------------------------
    */

    protected function getGrantorId(): int
    {
        return $this->requirePositiveInteger(
            'IVISION_TEMPLATE_GRANTOR_ID'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Environment Input
    |--------------------------------------------------------------------------
    */

    protected function requirePositiveInteger(
        string $name
    ): int {
        $value = getenv($name);

        if (
            $value === false
            || trim($value) === ''
        ) {
            throw new RuntimeException(
                "The {$name} environment variable must be explicitly supplied."
            );
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($validated === false) {
            throw new RuntimeException(
                "The {$name} environment variable must contain a valid positive integer."
            );
        }

        return $validated;
    }

    /*
    |--------------------------------------------------------------------------
    | Explicit Permission Profile
    |--------------------------------------------------------------------------
    */

    protected function getRequestedProfile(): string
    {
        $profile = getenv(
            'IVISION_TEMPLATE_PERMISSION_PROFILE'
        );

        if (
            $profile === false
            || trim($profile) === ''
        ) {
            throw new RuntimeException(
                'An explicit website template permission profile is required.'
            );
        }

        return trim($profile);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Requested Profile
    |--------------------------------------------------------------------------
    */

    protected function getProfilePermissions(
        WebsiteTemplatePermissionService $service,
        string $profile
    ): array {
        $permissions =
            $service->permissionsForProfile(
                $profile
            );

        if ($permissions === []) {
            throw new RuntimeException(
                'The requested website template permission profile is invalid or empty.'
            );
        }

        foreach ($permissions as $permission) {
            if (
                !is_string($permission)
                || !str_starts_with(
                    $permission,
                    self::PERMISSION_PREFIX
                )
                || !$service->isRegistered(
                    $permission
                )
            ) {
                throw new RuntimeException(
                    'An invalid website template permission was detected.'
                );
            }
        }

        return array_values(
            array_unique($permissions)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Execution Safety
    |--------------------------------------------------------------------------
    |
    | This initial provisioning mechanism is restricted
    | to local development and the isolated recovery database.
    |
    | Production permission provisioning requires a separately
    | reviewed and audited administrative workflow.
    |
    */

    protected function ensureExecutionIsAllowed(): void
    {
        if (!app()->runningInConsole()) {
            throw new RuntimeException(
                'Website template permission provisioning requires console access.'
            );
        }

        if (!app()->environment('local')) {
            throw new RuntimeException(
                'This permission seeder is restricted to the local environment.'
            );
        }

        $database = DB::connection()
            ->getDatabaseName();

        if (!in_array(
            $database,
            [
                'ivision',
                'ivision_recovery',
            ],
            true
        )) {
            throw new RuntimeException(
                'Permission provisioning is restricted to approved IVISION development databases.'
            );
        }

        if (
            getenv(
                'IVISION_TEMPLATE_PERMISSION_PROVISIONING'
            ) !== 'approved'
        ) {
            throw new RuntimeException(
                'Explicit permission provisioning approval is required.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Validation
    |--------------------------------------------------------------------------
    */

    protected function requireAdministrator(
        int $userId,
        WebsiteTemplatePermissionService $service
    ): User {
        $user = User::query()
            ->find($userId);

        if (!$user) {
            throw new RuntimeException(
                "Administrator ID {$userId} was not found."
            );
        }

        if (!$service->isAdministrator($user)) {
            throw new RuntimeException(
                "User ID {$userId} is not an eligible platform administrator."
            );
        }

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Display Provisioning Summary
    |--------------------------------------------------------------------------
    */

    protected function displayProvisioningSummary(
        User $administrator,
        User $grantor,
        string $profile,
        array $permissions
    ): void {
        $this->command?->newLine();

        $this->command?->info(
            'IVISION Website Template Permission Provisioning'
        );

        $this->command?->line(
            'Database: '
            . DB::connection()->getDatabaseName()
        );

        $this->command?->line(
            'Administrator ID: '
            . $administrator->id
        );

        $this->command?->line(
            'Administrator email: '
            . $administrator->email
        );

        $this->command?->line(
            'Grantor ID: '
            . $grantor->id
        );

        $this->command?->line(
            'Grantor email: '
            . $grantor->email
        );

        $this->command?->line(
            'Permission profile: '
            . $profile
        );

        $this->command?->line(
            'Requested permissions: '
            . count($permissions)
        );

        $this->command?->newLine();

        foreach ($permissions as $permission) {
            $this->command?->line(
                ' - ' . $permission
            );
        }

        $this->command?->newLine();

        $this->command?->warn(
            'Existing permission records will not be modified.'
        );

        $this->command?->warn(
            'Expired permissions will not be automatically renewed.'
        );

        $this->command?->warn(
            'Only missing website template permissions will be created.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Interactive Confirmation
    |--------------------------------------------------------------------------
    */

    protected function confirmProvisioning(): bool
    {
        if (!$this->command) {
            return false;
        }

        if (
            $this->command->option('no-interaction')
        ) {
            return false;
        }

        return $this->command->confirm(
            'Do you approve granting the listed permissions to this administrator?',
            false
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Provision Missing Permissions
    |--------------------------------------------------------------------------
    */

    protected function provisionPermissions(
        User $administrator,
        User $grantor,
        array $permissions,
        WebsiteTemplatePermissionService $service
    ): array {
        $result = [

            'administrator_id' =>
                $administrator->id,

            'granted_by' =>
                $grantor->id,

            'requested' =>
                count($permissions),

            'created' => [],

            'already_active' => [],

            'existing_inactive' => [],

        ];

        foreach ($permissions as $permission) {
            if (
                !$service->isRegistered(
                    $permission
                )
            ) {
                throw new RuntimeException(
                    'An unregistered permission was encountered.'
                );
            }

            $existing =
                PlatformAdminPermission::query()
                    ->where(
                        'user_id',
                        $administrator->id
                    )
                    ->where(
                        'permission',
                        $permission
                    )
                    ->lockForUpdate()
                    ->first();

            if ($existing) {
                if (
                    $service->has(
                        $administrator,
                        $permission
                    )
                ) {
                    $result[
                        'already_active'
                    ][] = $permission;
                } else {
                    $result[
                        'existing_inactive'
                    ][] = $permission;
                }

                continue;
            }

            $record =
                new PlatformAdminPermission();

            $record->user_id =
                $administrator->id;

            $record->permission =
                $permission;

            $record->granted_by =
                $grantor->id;

            $record->granted_at =
                now();

            $record->expires_at =
                null;

            if (!$record->save()) {
                throw new RuntimeException(
                    'Unable to save the requested permission.'
                );
            }

            $result['created'][] =
                $permission;
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Provisioning Results
    |--------------------------------------------------------------------------
    */

    protected function displayResults(
        array $result
    ): void {
        $this->command?->newLine();

        $this->command?->info(
            'Website template permission provisioning completed.'
        );

        $this->command?->table(
            [
                'Result',
                'Count',
            ],
            [
                [
                    'Requested permissions',
                    $result['requested'],
                ],
                [
                    'New permissions created',
                    count(
                        $result['created']
                    ),
                ],
                [
                    'Existing active permissions preserved',
                    count(
                        $result['already_active']
                    ),
                ],
                [
                    'Existing inactive permissions preserved',
                    count(
                        $result['existing_inactive']
                    ),
                ],
            ]
        );

        if ($result['created'] !== []) {
            $this->command?->info(
                'New permissions:'
            );

            foreach (
                $result['created']
                as $permission
            ) {
                $this->command?->line(
                    ' + ' . $permission
                );
            }
        }

        if (
            $result['existing_inactive']
            !== []
        ) {
            $this->command?->warn(
                'The following existing inactive permissions were preserved:'
            );

            foreach (
                $result['existing_inactive']
                as $permission
            ) {
                $this->command?->line(
                    ' - ' . $permission
                );
            }
        }

        $this->command?->newLine();

        $this->command?->info(
            'Existing finance, communication and other platform permissions remain unchanged.'
        );
    }
}