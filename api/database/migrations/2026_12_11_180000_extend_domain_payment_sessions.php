<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_payments', function (Blueprint $table) {
            $table->string('idempotency_key', 100)
                ->nullable()
                ->unique();

            $table->jsonb('checkout_request')
                ->nullable();

            $table->timestampTz('checkout_expires_at')
                ->nullable();

            $table->timestampTz('checkout_created_at')
                ->nullable();

            $table->timestampTz('failed_at')
                ->nullable();

            $table->timestampTz('cancelled_at')
                ->nullable();

            $table->string('failure_code', 100)
                ->nullable();

            $table->string('stripe_charge_id', 255)
                ->nullable();

            $table->unsignedBigInteger('fee_minor')
                ->nullable();

            $table->unsignedBigInteger('refunded_minor')
                ->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('domain_payments', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);

            $table->dropColumn([
                'idempotency_key',
                'checkout_request',
                'checkout_expires_at',
                'checkout_created_at',
                'failed_at',
                'cancelled_at',
                'failure_code',
                'stripe_charge_id',
                'fee_minor',
                'refunded_minor',
            ]);
        });
    }
};
