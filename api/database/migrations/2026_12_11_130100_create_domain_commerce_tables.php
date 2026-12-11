<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_carts', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('environment', 20);
            $table->string('currency', 3)->default('GBP');
            $table->string('status', 30)->default('open');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('domain_cart_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_cart_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('domain_extension_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_price_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('domain_name', 253);
            $table->unsignedSmallInteger('registration_years');
            $table->unsignedBigInteger('quoted_price_minor');
            $table->unsignedBigInteger('renewal_price_minor')->nullable();
            $table->timestampTz('availability_checked_at');
            $table->timestampTz('quote_expires_at');
            $table->timestampsTz();

            $table->unique([
                'domain_cart_id',
                'domain_name',
            ]);
        });

        Schema::create('domain_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_cart_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_contact_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('environment', 20);
            $table->string('currency', 3)->default('GBP');

            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->unsignedBigInteger('tax_minor')->default(0);
            $table->unsignedBigInteger('total_minor');

            $table->string('status', 30)->default('pending_payment');

            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('completed_at')->nullable();

            $table->timestampsTz();

            $table->index(['user_id', 'status']);
        });

        Schema::create('domain_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_extension_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_price_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('domain_name', 253);
            $table->unsignedSmallInteger('registration_years');
            $table->unsignedBigInteger('retail_price_minor');
            $table->unsignedBigInteger('renewal_price_minor')->nullable();
            $table->string('cost_currency', 3);
            $table->unsignedBigInteger('registrar_cost_minor');

            $table->string('status', 30)
                ->default('pending_payment');

            $table->uuid('registration_reference')->unique();

            $table->timestampTz('registered_at')->nullable();
            $table->timestampsTz();

            $table->unique([
                'domain_order_id',
                'domain_name',
            ]);
        });

        Schema::create('domain_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('domain_order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('stripe_environment', 10);
            $table->string('stripe_account_id', 255);

            $table->string('stripe_checkout_session_id')
                ->nullable();

            $table->string('stripe_payment_intent_id')
                ->nullable();

            $table->string('currency', 3);
            $table->unsignedBigInteger('amount_minor');

            $table->string('status', 30)->default('pending');

            $table->timestampTz('settled_at')->nullable();
            $table->timestampsTz();

            $table->unique([
                'stripe_environment',
                'stripe_account_id',
                'stripe_checkout_session_id',
            ], 'domain_payments_checkout_unique');

            $table->unique([
                'stripe_environment',
                'stripe_account_id',
                'stripe_payment_intent_id',
            ], 'domain_payments_intent_unique');
        });

        DB::statement("
            CREATE UNIQUE INDEX domain_carts_one_open
            ON domain_carts (user_id, environment)
            WHERE status = 'open'
        ");

        foreach (['domain_carts', 'domain_orders'] as $table) {
            DB::statement("
                ALTER TABLE {$table}
                ADD CONSTRAINT {$table}_environment_check
                CHECK (environment IN ('sandbox', 'production'))
            ");
        }

        DB::statement("
            ALTER TABLE domain_orders
            ADD CONSTRAINT domain_orders_amount_check
            CHECK (
                subtotal_minor >= 0
                AND discount_minor >= 0
                AND tax_minor >= 0
                AND total_minor >= 0
                AND discount_minor <= subtotal_minor
                AND total_minor =
                    subtotal_minor - discount_minor + tax_minor
            )
        ");

        DB::statement("
            ALTER TABLE domain_cart_items
            ADD CONSTRAINT domain_cart_items_amount_check
            CHECK (
                registration_years >= 1
                AND quoted_price_minor > 0
                AND quote_expires_at > availability_checked_at
            )
        ");

        DB::statement("
            ALTER TABLE domain_order_items
            ADD CONSTRAINT domain_order_items_amount_check
            CHECK (
                registration_years >= 1
                AND retail_price_minor > 0
                AND registrar_cost_minor >= 0
            )
        ");

        DB::statement("
            ALTER TABLE domain_payments
            ADD CONSTRAINT domain_payments_environment_check
            CHECK (stripe_environment IN ('test', 'live'))
        ");

        DB::statement("
            ALTER TABLE domain_payments
            ADD CONSTRAINT domain_payments_amount_check
            CHECK (amount_minor > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_payments');
        Schema::dropIfExists('domain_order_items');
        Schema::dropIfExists('domain_orders');
        Schema::dropIfExists('domain_cart_items');
        Schema::dropIfExists('domain_carts');
    }
};
