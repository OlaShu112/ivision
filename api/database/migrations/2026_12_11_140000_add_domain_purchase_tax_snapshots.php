<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            $table->char('billing_country', 2)->nullable();

            $table->string('buyer_type', 20)->nullable();

            $table->string('tax_treatment', 50)->nullable();

            $table->jsonb('tax_snapshot')->nullable();

            $table->timestampTz('tax_calculated_at')->nullable();
        });

        Schema::table('domain_order_items', function (Blueprint $table) {
            $table->foreignId('platform_tax_rate_id')
                ->nullable()
                ->constrained('platform_tax_rates')
                ->restrictOnDelete();

            $table->unsignedInteger('tax_rate_basis_points')
                ->nullable();

            $table->boolean('tax_inclusive')->nullable();

            $table->unsignedBigInteger('net_minor')->nullable();

            $table->unsignedBigInteger('discount_minor')->default(0);

            $table->unsignedBigInteger('tax_minor')->nullable();

            $table->unsignedBigInteger('total_minor')->nullable();

            $table->jsonb('tax_snapshot')->nullable();
        });

        DB::statement("
            ALTER TABLE domain_order_items
            ADD CONSTRAINT domain_order_items_tax_rate_check
            CHECK (
                tax_rate_basis_points IS NULL
                OR tax_rate_basis_points BETWEEN 0 AND 10000
            )
        ");

        DB::statement("
            ALTER TABLE domain_order_items
            ADD CONSTRAINT domain_order_items_tax_total_check
            CHECK (
                (
                    net_minor IS NULL
                    AND tax_minor IS NULL
                    AND total_minor IS NULL
                )
                OR (
                    net_minor IS NOT NULL
                    AND tax_minor IS NOT NULL
                    AND total_minor IS NOT NULL
                    AND net_minor >= 0
                    AND tax_minor >= 0
                    AND total_minor = net_minor + tax_minor
                )
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE domain_order_items
            DROP CONSTRAINT IF EXISTS
                domain_order_items_tax_rate_check
        ");

        DB::statement("
            ALTER TABLE domain_order_items
            DROP CONSTRAINT IF EXISTS
                domain_order_items_tax_total_check
        ");

        Schema::table('domain_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'platform_tax_rate_id'
            );

            $table->dropColumn([
                'tax_rate_basis_points',
                'tax_inclusive',
                'net_minor',
                'discount_minor',
                'tax_minor',
                'total_minor',
                'tax_snapshot',
            ]);
        });

        Schema::table('domain_orders', function (Blueprint $table) {
            $table->dropColumn([
                'billing_country',
                'buyer_type',
                'tax_treatment',
                'tax_snapshot',
                'tax_calculated_at',
            ]);
        });
    }
};
