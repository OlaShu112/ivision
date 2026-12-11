<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_registration_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('domain_order_item_id')
                ->unique()
                ->constrained('domain_order_items')
                ->restrictOnDelete();

            $table->foreignId('domain_registrar_credential_id')
                ->constrained('domain_registrar_credentials')
                ->restrictOnDelete();

            $table->unsignedBigInteger('credential_version');

            $table->string('domain_name', 253);
            $table->string('environment', 20);
            $table->string('status', 30)->default('pending');

            $table->string('registrar_domain_id')->nullable();
            $table->string('registrar_order_id')->nullable();
            $table->string('registrar_transaction_id')->nullable();

            $table->string('failure_code', 100)->nullable();
            $table->text('response_snapshot')->nullable();

            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();

            $table->timestampsTz();

            $table->index(['status', 'created_at']);
        });

        Schema::create('domain_refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('domain_payment_id')
                ->constrained('domain_payments')
                ->restrictOnDelete();

            $table->foreignId('domain_order_item_id')
                ->unique()
                ->constrained('domain_order_items')
                ->restrictOnDelete();

            $table->string('idempotency_key')->unique();
            $table->string('stripe_refund_id')->nullable()->unique();

            $table->string('stripe_account_id');
            $table->string('stripe_environment', 10);

            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');

            $table->string('status', 30)->default('pending');
            $table->string('reason', 100);
            $table->string('failure_code', 100)->nullable();

            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('reconciled_at')->nullable();
            $table->timestampTz('succeeded_at')->nullable();

            $table->timestampsTz();

            $table->index(['status', 'created_at']);
        });

        DB::statement("
            ALTER TABLE domain_registration_attempts
            ADD CONSTRAINT domain_registration_status_check
            CHECK (
                status IN (
                    'pending',
                    'submitting',
                    'registered',
                    'failed',
                    'requires_review'
                )
            )
        ");

        DB::statement("
            ALTER TABLE domain_registration_attempts
            ADD CONSTRAINT domain_registration_environment_check
            CHECK (environment IN ('sandbox', 'production'))
        ");

        DB::statement("
            ALTER TABLE domain_refunds
            ADD CONSTRAINT domain_refund_amount_check
            CHECK (amount_minor > 0)
        ");

        DB::statement("
            ALTER TABLE domain_refunds
            ADD CONSTRAINT domain_refund_status_check
            CHECK (
                status IN (
                    'pending',
                    'submitting',
                    'processing',
                    'succeeded',
                    'failed',
                    'requires_review'
                )
            )
        ");

        DB::statement("
            ALTER TABLE domain_refunds
            ADD CONSTRAINT domain_refund_environment_check
            CHECK (stripe_environment IN ('test', 'live'))
        ");
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Automatic rollback disabled to protect domain fulfilment and refund records.'
        );
    }
};
