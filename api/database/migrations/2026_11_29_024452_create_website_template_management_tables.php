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
        | Website Templates
        |--------------------------------------------------------------------------
        |
        | Master catalogue of IVISION website templates.
        | Managed by authorised platform administrators.
        |
        */

        Schema::create('website_templates', function (Blueprint $table) {

            $table->id();

            $table->string('name');
            $table->string('slug')->unique();

            $table->string('category', 100);

            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();

            $table->string('preview_image', 500)->nullable();
            $table->string('thumbnail_image', 500)->nullable();
            $table->string('demo_url', 500)->nullable();

            $table->json('features')->nullable();
            $table->json('supported_modules')->nullable();
            $table->json('supported_business_types')->nullable();

            $table->string('status', 30)->default('draft');

            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_public')->default(false);

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'is_active', 'is_public'],
                'wt_catalogue_index'
            );

            $table->index(
                ['category', 'is_active'],
                'wt_category_index'
            );

            $table->index(
                ['is_featured', 'sort_order'],
                'wt_featured_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Versions
        |--------------------------------------------------------------------------
        |
        | Stores versioned template configurations.
        | Existing business websites can retain their published version.
        |
        */

        Schema::create('website_template_versions', function (Blueprint $table) {

            $table->id();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->string('version', 30);

            $table->string('renderer_key', 100);

            $table->string('name')->nullable();

            $table->text('description')->nullable();
            $table->text('release_notes')->nullable();

            $table->json('default_settings')->nullable();
            $table->json('layout_configuration')->nullable();
            $table->json('supported_sections')->nullable();
            $table->json('supported_modules')->nullable();
            $table->json('compatibility')->nullable();

            $table->string('preview_image', 500)->nullable();

            $table->string('status', 30)->default('draft');

            $table->boolean('is_current')->default(false);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('published_at')->nullable();
            $table->timestamp('deprecated_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['website_template_id', 'version'],
                'wt_version_unique'
            );

            $table->index(
                ['website_template_id', 'status'],
                'wt_version_status_index'
            );

            $table->index(
                ['website_template_id', 'is_current'],
                'wt_current_version_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Prices
        |--------------------------------------------------------------------------
        |
        | Super Admin-controlled pricing.
        | Monetary values are stored in minor currency units.
        |
        | Examples:
        | GBP 0.00  = 0
        | GBP 29.99 = 2999
        |
        */

        Schema::create('website_template_prices', function (Blueprint $table) {

            $table->id();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->string('name')->nullable();

            $table->string('pricing_type', 30)->default('one_time');

            $table->char('currency', 3)->default('gbp');

            $table->unsignedBigInteger('price_minor');

            $table->unsignedBigInteger('sale_price_minor')->nullable();

            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();

            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();

            $table->string('stripe_sale_price_id')->nullable();

            $table->boolean('livemode')->default(false);

            $table->boolean('is_active')->default(false);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                [
                    'website_template_id',
                    'currency',
                    'livemode',
                    'is_active',
                ],
                'wt_price_active_index'
            );

            $table->index(
                ['sale_starts_at', 'sale_ends_at'],
                'wt_price_sale_index'
            );

            $table->index(
                ['starts_at', 'ends_at'],
                'wt_price_period_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Subscription Plan Templates
        |--------------------------------------------------------------------------
        |
        | Determines which templates are included in existing
        | IVISION subscription packages.
        |
        */

        Schema::create('subscription_plan_templates', function (Blueprint $table) {

            $table->id();

            $table->foreignId('subscription_plan_id')
                ->constrained('subscription_plans')
                ->restrictOnDelete();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->boolean('is_included')->default(true);

            $table->boolean('is_active')->default(false);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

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
                ['subscription_plan_id', 'website_template_id'],
                'spt_plan_template_unique'
            );

            $table->index(
                ['subscription_plan_id', 'is_active'],
                'spt_plan_active_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Purchases
        |--------------------------------------------------------------------------
        |
        | Records standalone template purchases.
        | Integrates with the existing platform financial infrastructure.
        |
        */

        Schema::create('website_template_purchases', function (Blueprint $table) {

            $table->id();

            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->foreignId('website_template_version_id')
                ->constrained('website_template_versions')
                ->restrictOnDelete();

            $table->foreignId('website_template_price_id')
                ->constrained('website_template_prices')
                ->restrictOnDelete();

            $table->foreignId('platform_invoice_id')
                ->nullable()
                ->constrained('platform_invoices')
                ->restrictOnDelete();

            $table->foreignId('purchased_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reference')->unique();

            $table->string('idempotency_key')->unique();

            $table->string('provider', 50)->default('stripe');

            $table->string('stripe_customer_id')->nullable();

            $table->string('stripe_checkout_session_id')
                ->nullable()
                ->unique();

            $table->string('stripe_payment_intent_id')
                ->nullable()
                ->unique();

            $table->string('stripe_charge_id')->nullable();

            $table->char('currency', 3)->default('gbp');

            $table->unsignedBigInteger('subtotal_minor');

            $table->unsignedBigInteger('discount_minor')->default(0);

            $table->unsignedBigInteger('tax_minor')->default(0);

            $table->unsignedBigInteger('total_minor');

            $table->unsignedBigInteger('amount_paid_minor')->default(0);

            $table->unsignedBigInteger('fee_minor')->default(0);

            $table->unsignedBigInteger('refunded_minor')->default(0);

            $table->string('status', 30)->default('pending');

            $table->string('payment_method', 50)->nullable();

            $table->boolean('livemode')->default(false);

            $table->json('pricing_snapshot')->nullable();

            $table->json('metadata')->nullable();

            $table->text('failure_reason')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->timestamps();

            $table->index(
                ['store_id', 'status'],
                'wt_purchase_store_index'
            );

            $table->index(
                ['website_template_id', 'status'],
                'wt_purchase_template_index'
            );

            $table->index(
                ['livemode', 'status', 'paid_at'],
                'wt_purchase_payment_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Licenses
        |--------------------------------------------------------------------------
        |
        | Controls business-specific template entitlements.
        |
        | License sources:
        | - legacy
        | - free
        | - purchase
        | - subscription
        | - administrator
        |
        */

        Schema::create('website_template_licenses', function (Blueprint $table) {

            $table->id();

            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->foreignId('website_template_purchase_id')
                ->nullable()
                ->constrained('website_template_purchases')
                ->restrictOnDelete();

            $table->foreignId('store_subscription_id')
                ->nullable()
                ->constrained('store_subscriptions')
                ->restrictOnDelete();

            $table->foreignId('subscription_plan_template_id')
                ->nullable()
                ->constrained('subscription_plan_templates')
                ->restrictOnDelete();

            $table->string('reference')->unique();

            $table->string('source_key', 191)->unique();

            $table->string('source_type', 30);

            $table->string('status', 30)->default('pending');

            $table->boolean('livemode')->default(false);

            $table->boolean('includes_updates')->default(true);

            $table->timestamp('granted_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->text('revocation_reason')->nullable();

            $table->foreignId('granted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('revoked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(
                ['store_id', 'website_template_id', 'status'],
                'wt_license_store_index'
            );

            $table->index(
                ['status', 'expires_at'],
                'wt_license_expiry_index'
            );

            $table->index(
                ['source_type', 'livemode'],
                'wt_license_source_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Assignments
        |--------------------------------------------------------------------------
        |
        | Separates draft template selection from the published website.
        | Existing store_themes settings remain unchanged.
        |
        */

        Schema::create('website_template_assignments', function (Blueprint $table) {

            $table->id();

            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->foreignId('website_template_version_id')
                ->constrained('website_template_versions')
                ->restrictOnDelete();

            $table->foreignId('website_template_license_id')
                ->constrained('website_template_licenses')
                ->restrictOnDelete();

            // Supported environments: draft and published.
            $table->string('environment', 20)->default('draft');

            $table->json('configuration')->nullable();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['store_id', 'environment'],
                'wt_assignment_environment_unique'
            );

            $table->index(
                ['website_template_id', 'environment'],
                'wt_assignment_template_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Website Template Price Histories
        |--------------------------------------------------------------------------
        |
        | Records administrative pricing changes.
        | Previous purchase prices must remain unaffected.
        |
        */

        Schema::create('website_template_price_histories', function (Blueprint $table) {

            $table->id();

            $table->foreignId('website_template_id')
                ->constrained('website_templates')
                ->restrictOnDelete();

            $table->foreignId('website_template_price_id')
                ->nullable()
                ->constrained(
                    table: 'website_template_prices',
                    indexName: 'wt_history_price_fk'
                )
                ->restrictOnDelete();

            $table->string('action', 50);

            $table->char('currency', 3)->default('gbp');

            $table->unsignedBigInteger('previous_price_minor')
                ->nullable();

            $table->unsignedBigInteger('new_price_minor')
                ->nullable();

            $table->unsignedBigInteger('previous_sale_price_minor')
                ->nullable();

            $table->unsignedBigInteger('new_sale_price_minor')
                ->nullable();

            $table->json('previous_values')->nullable();

            $table->json('new_values')->nullable();

            $table->text('reason')->nullable();

            $table->boolean('livemode')->default(false);

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['website_template_id', 'created_at'],
                'wt_price_history_index'
            );

            $table->index(
                ['changed_by', 'created_at'],
                'wt_price_history_admin_index'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Reverse Migration
    |--------------------------------------------------------------------------
    |
    | Removes only the tables introduced by this migration.
    | Existing IVISION tables are not affected.
    |
    */

    public function down(): void
    {
        Schema::dropIfExists('website_template_price_histories');

        Schema::dropIfExists('website_template_assignments');

        Schema::dropIfExists('website_template_licenses');

        Schema::dropIfExists('website_template_purchases');

        Schema::dropIfExists('subscription_plan_templates');

        Schema::dropIfExists('website_template_prices');

        Schema::dropIfExists('website_template_versions');

        Schema::dropIfExists('website_templates');
    }
};