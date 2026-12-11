<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_payment_settings', function (Blueprint $table) {
            $table->text('subscription_webhook_secret')->nullable();
            $table->timestamp('webhook_verified_at')->nullable();
            $table->timestamp('subscription_webhook_verified_at')->nullable();
        });

        Schema::create('store_stripe_credentials', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            $table->string('environment', 10);
            $table->text('publishable_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->string('stripe_account_id')->nullable();
            $table->string('status', 30)->default('not_configured');
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('credential_version')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'environment']);
        });

        Schema::create('subscription_plan_stripe_prices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_plan_id')
                ->constrained('subscription_plans')
                ->restrictOnDelete();

            $table->string('environment', 10);
            $table->string('stripe_account_id');
            $table->string('stripe_monthly_price_id')->nullable();
            $table->string('stripe_annual_price_id')->nullable();
            $table->string('currency', 3)->default('GBP');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique([
                'subscription_plan_id',
                'environment',
                'stripe_account_id',
            ], 'subscription_plan_stripe_environment_unique');
        });

        foreach (['orders', 'store_subscriptions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('stripe_environment', 10)->nullable();
                $table->string('stripe_account_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['orders', 'store_subscriptions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn([
                    'stripe_environment',
                    'stripe_account_id',
                ]);
            });
        }

        Schema::dropIfExists('subscription_plan_stripe_prices');
        Schema::dropIfExists('store_stripe_credentials');

        Schema::table('platform_payment_settings', function (Blueprint $table) {
            $table->dropColumn([
                'subscription_webhook_secret',
                'webhook_verified_at',
                'subscription_webhook_verified_at',
            ]);
        });
    }
};
