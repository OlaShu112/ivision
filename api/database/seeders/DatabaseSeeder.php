<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Initialise IVISION platform reference data.
     *
     * Supports PostgreSQL and MySQL.
     */
    public function run(): void
    {
        $this->command->info(
            '========================================'
        );

        $this->command->info(
            'IVISION PLATFORM INITIALISATION'
        );

        $this->command->info(
            '========================================'
        );

        $this->command->info(
            'Database driver: ' .
            DB::connection()->getDriverName()
        );

        $this->command->info(
            'Database: ' .
            DB::connection()->getDatabaseName()
        );

        /*
        |--------------------------------------------------------------------------
        | Business Management
        |--------------------------------------------------------------------------
        */

        $this->command->info(
            'Initialising business categories...'
        );

        $this->call([
            BusinessCategorySeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | International Configuration
        |--------------------------------------------------------------------------
        */

        $this->command->info(
            'Initialising international configuration...'
        );

        $this->call([
            CurrencySeeder::class,
            CountrySeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Finance Configuration
        |--------------------------------------------------------------------------
        */

        $this->command->info(
            'Initialising finance configuration...'
        );

        $this->call([
            PlatformExpenseCategorySeeder::class,
            PlatformTaxRateSeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Communication Configuration
        |--------------------------------------------------------------------------
        */

        $this->command->info(
            'Initialising communication configuration...'
        );

        $this->call([
            PlatformEmailTemplateSeeder::class,
            PlatformAutomationRuleSeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Completion
        |--------------------------------------------------------------------------
        */

        $this->command->newLine();

        $this->command->info(
            'IVISION reference data initialised successfully.'
        );

        $this->command->warn(
            'Administrative permission provisioning must be performed separately.'
        );

        $this->command->warn(
            'Subscription plans and official website templates require separate initialisation.'
        );
    }
}
