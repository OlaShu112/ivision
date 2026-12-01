<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Supported Currencies
        |--------------------------------------------------------------------------
        */

        Schema::create('currencies', function (Blueprint $table) {
            $table->id();

            $table->string('code', 3)->unique();

            $table->string('name', 100);

            $table->string('symbol', 20);

            $table->unsignedTinyInteger('decimal_places')
                ->default(2);

            $table->string('locale', 20)
                ->nullable();

            $table->boolean('is_active')
                ->default(false);

            $table->boolean('payments_enabled')
                ->default(false);

            $table->boolean('automatic_conversion_enabled')
                ->default(false);

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->timestamps();

            $table->index('is_active');
        });

        /*
        |--------------------------------------------------------------------------
        | Countries and Markets
        |--------------------------------------------------------------------------
        */

        Schema::create('countries', function (Blueprint $table) {
            $table->id();

            $table->string('code', 2)->unique();

            $table->string('name', 150);

            $table->foreignId('currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->string('region', 100)
                ->nullable();

            $table->string('locale', 20)
                ->nullable();

            $table->boolean('is_active')
                ->default(false);

            $table->boolean('registration_enabled')
                ->default(false);

            $table->boolean('payments_enabled')
                ->default(false);

            $table->timestamps();

            $table->index('is_active');
            $table->index('region');
        });

        /*
        |--------------------------------------------------------------------------
        | Exchange Rate History
        |--------------------------------------------------------------------------
        */

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('base_currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->foreignId('target_currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->decimal('rate', 24, 12);

            $table->string('provider', 100);

            $table->string('source_reference', 255)
                ->nullable();

            $table->boolean('is_manual')
                ->default(false);

            $table->timestamp('effective_at');

            $table->timestamp('expires_at')
                ->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                [
                    'base_currency_id',
                    'target_currency_id',
                    'effective_at',
                ],
                'exchange_rate_lookup_idx'
            );

            $table->index('expires_at');
        });

        /*
        |--------------------------------------------------------------------------
        | International Subscription Plan Prices
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'subscription_plan_prices',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('subscription_plan_id')
                    ->constrained('subscription_plans')
                    ->restrictOnDelete();

                $table->foreignId('currency_id')
                    ->constrained('currencies')
                    ->restrictOnDelete();

                $table->unsignedBigInteger(
                    'monthly_price_minor'
                );

                $table->unsignedBigInteger(
                    'annual_price_minor'
                );

                $table->string('pricing_source', 30)
                    ->default('manual');

                $table->foreignId('exchange_rate_id')
                    ->nullable()
                    ->constrained('exchange_rates')
                    ->restrictOnDelete();

                $table->string('stripe_monthly_price_id')
                    ->nullable();

                $table->string('stripe_annual_price_id')
                    ->nullable();

                $table->boolean('livemode')
                    ->default(false);

                $table->boolean('is_active')
                    ->default(false);

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamps();

                $table->unique(
                    [
                        'subscription_plan_id',
                        'currency_id',
                        'livemode',
                    ],
                    'subscription_plan_currency_unique'
                );

                $table->index(
                    [
                        'currency_id',
                        'is_active',
                        'livemode',
                    ],
                    'subscription_currency_active_idx'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_prices');

        Schema::dropIfExists('exchange_rates');

        Schema::dropIfExists('countries');

        Schema::dropIfExists('currencies');
    }
};