<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Services\MarketplaceManagement\MerchantProfileService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MerchantProfileSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Local Development Safety
        |--------------------------------------------------------------------------
        */

        if (!app()->environment('local')) {
            throw new RuntimeException(
                'Merchant profile initialisation is restricted '
                . 'to the local development environment.'
            );
        }

        $database = DB::selectOne(
            'SELECT DATABASE() AS database_name'
        )->database_name;

        if ($database !== 'ivision') {
            throw new RuntimeException(
                'Unexpected database. Initialisation cancelled.'
            );
        }

        if (
            getenv('IVISION_MERCHANT_PROFILE_INITIALISATION')
            !== 'approved'
        ) {
            throw new RuntimeException(
                'Explicit merchant profile initialisation '
                . 'approval is required.'
            );
        }

        $service = app(
            MerchantProfileService::class
        );

        $created = 0;
        $existing = 0;

        $this->command?->info(
            'IVISION Merchant Profile Initialisation'
        );

        $this->command?->line(
            "Database: {$database}"
        );

        /*
        |--------------------------------------------------------------------------
        | Independent Merchant Initialisation
        |--------------------------------------------------------------------------
        */

        Store::query()
            ->where('is_main', false)
            ->whereNotNull('user_id')
            ->select([
                'id',
                'user_id',
            ])
            ->chunkById(
                100,
                function ($stores) use (
                    $service,
                    &$created,
                    &$existing
                ) {

                    foreach ($stores as $store) {

                        $alreadyExists =
                            MarketplaceMerchantProfile::query()
                                ->where(
                                    'user_id',
                                    $store->user_id
                                )
                                ->exists();

                        $profile = $service->initialise(
                            (int) $store->user_id
                        );

                        if ($alreadyExists) {

                            $existing++;

                        } else {

                            $created++;

                            $this->command?->line(
                                'Initialised: '
                                . $profile->merchant_reference
                            );
                        }
                    }
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Initialisation Summary
        |--------------------------------------------------------------------------
        */

        $this->command?->newLine();

        $this->command?->info(
            "New merchant profiles: {$created}"
        );

        $this->command?->info(
            "Existing profiles preserved: {$existing}"
        );

        $this->command?->info(
            'Merchant profile initialisation completed.'
        );
    }
}
