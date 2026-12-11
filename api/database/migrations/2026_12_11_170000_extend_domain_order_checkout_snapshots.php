<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable();

            $table->string('checkout_fingerprint', 64)
                ->nullable();

            $table->text('billing_snapshot')->nullable();

            $table->text('registrant_snapshot')->nullable();

            $table->jsonb('pricing_snapshot')->nullable();

            $table->timestampTz('quote_expires_at')->nullable();

            $table->timestampTz('confirmed_at')->nullable();

            $table->unique(
                ['user_id', 'idempotency_key'],
                'domain_orders_user_idempotency_unique'
            );
        });

        Schema::table('domain_order_items', function (Blueprint $table) {
            $table->jsonb('pricing_snapshot')->nullable();

            $table->foreignId('domain_promotion_id')
                ->nullable()
                ->constrained('domain_promotions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('domain_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'domain_promotion_id'
            );

            $table->dropColumn('pricing_snapshot');
        });

        Schema::table('domain_orders', function (Blueprint $table) {
            $table->dropUnique(
                'domain_orders_user_idempotency_unique'
            );

            $table->dropColumn([
                'idempotency_key',
                'checkout_fingerprint',
                'billing_snapshot',
                'registrant_snapshot',
                'pricing_snapshot',
                'quote_expires_at',
                'confirmed_at',
            ]);
        });
    }
};
