<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_cart_items', function (Blueprint $table) {
            $table->string('promotion_code', 100)->nullable();

            $table->foreignId('domain_promotion_id')
                ->nullable()
                ->constrained('domain_promotions')
                ->restrictOnDelete();

            $table->char('billing_country', 2)
                ->default('GB');

            $table->string('buyer_type', 20)
                ->default('individual');

            $table->unsignedBigInteger('discount_minor')
                ->default(0);

            $table->unsignedBigInteger('tax_minor')
                ->default(0);

            $table->unsignedBigInteger('total_minor')
                ->nullable();

            $table->jsonb('quote_snapshot')
                ->nullable();
        });

        DB::statement("
            ALTER TABLE domain_cart_items
            ADD CONSTRAINT domain_cart_items_quote_valid
            CHECK (
                discount_minor >= 0
                AND discount_minor <= quoted_price_minor
                AND tax_minor >= 0
                AND (
                    total_minor IS NULL
                    OR total_minor >= tax_minor
                )
                AND buyer_type IN ('individual', 'business')
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE domain_cart_items
            DROP CONSTRAINT IF EXISTS
                domain_cart_items_quote_valid
        ");

        Schema::table('domain_cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'domain_promotion_id'
            );

            $table->dropColumn([
                'promotion_code',
                'billing_country',
                'buyer_type',
                'discount_minor',
                'tax_minor',
                'total_minor',
                'quote_snapshot',
            ]);
        });
    }
};
