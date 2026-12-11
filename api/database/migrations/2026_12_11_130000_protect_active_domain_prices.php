<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE UNIQUE INDEX
                domain_prices_unique_active_price
            ON domain_prices (
                domain_extension_id,
                environment,
                operation,
                registration_years
            )
            WHERE is_active = true
        ");
    }

    public function down(): void
    {
        DB::statement("
            DROP INDEX IF EXISTS
                domain_prices_unique_active_price
        ");
    }
};
