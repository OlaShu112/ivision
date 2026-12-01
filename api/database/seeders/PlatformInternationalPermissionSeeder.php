<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use App\Services\AuditService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformInternationalPermissionSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Identify Authorised Administrator
        |--------------------------------------------------------------------------
        */

        $email = trim(
            (string) getenv(
                'IVISION_INTERNATIONAL_ADMIN_EMAIL'
            )
        );

        if ($email === '') {
            throw new RuntimeException(
                'Set IVISION_INTERNATIONAL_ADMIN_EMAIL before running this seeder.'
            );
        }

        $administrator = User::query()
            ->where('email', $email)
            ->where('role', 'admin')
            ->first();

        if (!$administrator) {
            throw new RuntimeException(
                'The specified administrator account was not found.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve Configured Permissions
        |--------------------------------------------------------------------------
        */

        $permissions = array_keys(
            config('international.permissions', [])
        );

        if (empty($permissions)) {
            throw new RuntimeException(
                'International permissions have not been configured.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Initialise Permissions
        |--------------------------------------------------------------------------
        */

        $created = 0;
        $existing = 0;

        DB::transaction(function () use (
            $administrator,
            $permissions,
            &$created,
            &$existing
        ) {
            foreach ($permissions as $permission) {

                $record = PlatformAdminPermission::query()
                    ->firstOrCreate(
                        [
                            'user_id' =>
                                $administrator->id,

                            'permission' =>
                                $permission,
                        ],
                        [
                            'granted_by' => null,

                            'granted_at' => now(),

                            'expires_at' => null,
                        ]
                    );

                if (!$record->wasRecentlyCreated) {
                    $existing++;
                    continue;
                }

                $created++;

                app(AuditService::class)->record(
                    action:
                        'international.permission.initialized',

                    entityType: 'user',

                    entityId: $administrator->id,

                    metadata: [
                        'module' => 'international',

                        'permission' => $permission,

                        'outcome' => 'success',

                        'source' => 'database_seeder',
                    ]
                );
            }
        });

        /*
        |--------------------------------------------------------------------------
        | Seeder Summary
        |--------------------------------------------------------------------------
        */

        $this->command?->info(
            'IVISION International permissions initialized.'
        );

        $this->command?->info(
            'Administrator: '
            . $administrator->email
        );

        $this->command?->info(
            'Configured permissions: '
            . count($permissions)
        );

        $this->command?->info(
            'New permissions: ' . $created
        );

        $this->command?->info(
            'Existing permissions preserved: '
            . $existing
        );
    }
}