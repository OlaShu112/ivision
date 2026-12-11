<?php

namespace Database\Seeders;

use App\Models\DomainRegistrar;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainExtension;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DomainInfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            $registrar = DomainRegistrar::unguarded(
                fn () => DomainRegistrar::firstOrCreate(
                    ['code' => 'namecheap'],
                    [
                        'name' => 'Namecheap',
                        'is_enabled' => false,
                    ]
                )
            );

            foreach (['sandbox', 'production'] as $environment) {

                DomainRegistrarCredential::unguarded(
                    fn () => DomainRegistrarCredential::firstOrCreate(
                        [
                            'domain_registrar_id' => $registrar->id,
                            'environment' => $environment,
                        ],
                        [
                            'status' => 'not_configured',
                            'is_active' => false,
                            'credential_version' => 0,
                        ]
                    )
                );

            }

            $extensions = [
                'com' => 'The global standard',
                'co.uk' => 'Your British identity',
                'net' => 'Built for innovation',
                'org' => 'Make an impact',
                'store' => 'Built for commerce',
                'shop' => 'Made for retail',
                'io' => 'Technology and innovation',
                'co' => 'Business and entrepreneurship',
                'ai' => 'Artificial intelligence',
                'dev' => 'Developers and technology',
                'me' => 'Personal identity',
                'online' => 'Your online presence',
                'tech' => 'Technology businesses',
                'site' => 'Your digital destination',
                'uk' => 'United Kingdom identity',
            ];

            foreach ($extensions as $extension => $name) {

                DomainExtension::unguarded(
                    fn () => DomainExtension::firstOrCreate(
                        [
                            'domain_registrar_id' => $registrar->id,
                            'extension' => $extension,
                        ],
                        [
                            'display_name' => $name,
                            'is_featured' => in_array(
                                $extension,
                                config('domains.featured_extensions', []),
                                true
                            ),
                            'is_active' => false,
                            'registration_enabled' => false,
                            'renewal_enabled' => false,
                            'transfer_enabled' => false,
                        ]
                    )
                );

            }

        });

        $this->command->info(
            'IVISION domain infrastructure initialised.'
        );

        $this->command->info(
            'Registration and purchasing remain disabled.'
        );
    }
}
