<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_prices', function (Blueprint $table) {
            $table->decimal('exchange_rate', 18, 8)->nullable();

            $table->unsignedBigInteger(
                'converted_cost_minor'
            )->nullable();

            $table->string(
                'exchange_rate_source', 150
            )->nullable();

            $table->timestampTz(
                'exchange_rate_verified_at'
            )->nullable();

            $table->foreignId('exchange_rate_verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->jsonb(
                'currency_conversion_snapshot'
            )->nullable();
        });

        DB::statement("
            ALTER TABLE domain_prices
            ADD CONSTRAINT domain_prices_conversion_valid
            CHECK (
                (
                    exchange_rate IS NULL
                    AND converted_cost_minor IS NULL
                )
                OR
                (
                    exchange_rate IS NOT NULL
                    AND exchange_rate > 0
                    AND converted_cost_minor IS NOT NULL
                    AND converted_cost_minor >= 0
                )
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE domain_prices
            DROP CONSTRAINT IF EXISTS
                domain_prices_conversion_valid
        ");

        Schema::table('domain_prices', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'exchange_rate_verified_by'
            );

            $table->dropColumn([
                'exchange_rate',
                'converted_cost_minor',
                'exchange_rate_source',
                'exchange_rate_verified_at',
                'currency_conversion_snapshot',
            ]);
        });
    }
};
