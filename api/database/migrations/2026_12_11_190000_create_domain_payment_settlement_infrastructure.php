<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_payments', function (Blueprint $table) {
            $table->string('stripe_balance_transaction_id')
                ->nullable();

            $table->unsignedBigInteger('net_minor')
                ->nullable();

            $table->timestampTz('reconciled_at')
                ->nullable();

            $table->string('reconciliation_status', 30)
                ->default('pending');

            $table->string('reconciliation_error', 150)
                ->nullable();

            $table->jsonb('settlement_snapshot')
                ->nullable();

            $table->unique(
                'domain_order_id',
                'domain_payments_one_attempt_per_order'
            );

            $table->unique(
                [
                    'stripe_environment',
                    'stripe_account_id',
                    'stripe_charge_id',
                ],
                'domain_payments_unique_charge'
            );
        });

        Schema::create('domain_payment_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('stripe_event_id')->unique();

            $table->string('stripe_account_id');

            $table->string('event_type', 100);

            $table->boolean('livemode');

            $table->string('object_id')->nullable();

            $table->string('status', 30)
                ->default('received');

            $table->unsignedInteger('attempts')
                ->default(0);

            $table->string('failure_code', 100)
                ->nullable();

            $table->timestampTz('processed_at')
                ->nullable();

            $table->timestampsTz();

            $table->index(['status', 'created_at']);
        });

        DB::statement("
            ALTER TABLE domain_payments
            ADD CONSTRAINT domain_payment_settlement_amounts_check
            CHECK (
                refunded_minor >= 0
                AND refunded_minor <= amount_minor
                AND (fee_minor IS NULL OR fee_minor >= 0)
                AND (
                    net_minor IS NULL
                    OR (
                        fee_minor IS NOT NULL
                        AND net_minor = amount_minor - fee_minor
                    )
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'domain_payment_webhook_events'
        );

        DB::statement("
            ALTER TABLE domain_payments
            DROP CONSTRAINT IF EXISTS
            domain_payment_settlement_amounts_check
        ");

        Schema::table('domain_payments', function (Blueprint $table) {
            $table->dropUnique(
                'domain_payments_one_attempt_per_order'
            );

            $table->dropUnique(
                'domain_payments_unique_charge'
            );

            $table->dropColumn([
                'stripe_balance_transaction_id',
                'net_minor',
                'reconciled_at',
                'reconciliation_status',
                'reconciliation_error',
                'settlement_snapshot',
            ]);
        });
    }
};
