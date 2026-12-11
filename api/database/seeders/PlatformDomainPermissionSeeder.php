<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use App\Models\DomainAuditLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformDomainPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $email = getenv('IVISION_DOMAIN_ADMIN_EMAIL');

        if (!$email) {
            throw new RuntimeException(
                'IVISION_DOMAIN_ADMIN_EMAIL is required.'
            );
        }

        $administrator = User::query()
            ->where('email', $email)
            ->firstOrFail();

        if (!$administrator->isAdmin()) {
            throw new RuntimeException(
                'Selected user is not an administrator.'
            );
        }

        $permissions = config(
            'domain-permissions.permissions',
            []
        );

        DB::transaction(function () use (
            $administrator,
            $permissions
        ) {
            foreach ($permissions as $permission) {

                $record = PlatformAdminPermission::unguarded(
                    fn () => PlatformAdminPermission::firstOrCreate(
                        [
                            'user_id' => $administrator->id,
                            'permission' => $permission,
                        ],
                        [
                            'granted_by' => null,
                            'granted_at' => now(),
                            'expires_at' => null,
                        ]
                    )
                );

                if ($record->wasRecentlyCreated) {
                    $audit = new DomainAuditLog();

                    $audit->forceFill([
                        'actor_id' => null,
                        'action' => 'domains.permission.provisioned',
                        'entity_type' => 'platform_admin_permission',
                        'entity_id' => $record->id,
                        'metadata' => [
                            'administrator_id' => $administrator->id,
                            'permission' => $permission,
                            'source' => 'administrative_seeder',
                        ],
                        'created_at' => now(),
                    ])->save();
                }

                $this->command->info($permission);
            }
        });

        $this->command->info(
            'Domain permission provisioning completed.'
        );
    }
}
