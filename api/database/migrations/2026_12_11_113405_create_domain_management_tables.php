<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'IVISION Domains requires PostgreSQL.'
            );
        }

        Schema::create('domain_registrars', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('domain_registrar_credentials', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_registrar_id')
                ->constrained('domain_registrars')
                ->restrictOnDelete();

            $table->string('environment', 20);

            $table->text('api_username')->nullable();
            $table->text('api_key')->nullable();
            $table->text('account_username')->nullable();

            $table->string('client_ip', 45)->nullable();

            $table->string('status', 30)
                ->default('not_configured');

            $table->boolean('is_active')->default(false);

            $table->unsignedBigInteger('credential_version')
                ->default(0);

            $table->timestampTz('verified_at')->nullable();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique([
                'domain_registrar_id',
                'environment',
            ], 'domain_registrar_environment_unique');
        });

        Schema::create('domain_extensions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_registrar_id')
                ->constrained('domain_registrars')
                ->restrictOnDelete();

            $table->string('extension', 100);
            $table->string('display_name', 150)->nullable();
            $table->text('description')->nullable();

            $table->unsignedSmallInteger('minimum_years')
                ->nullable();

            $table->unsignedSmallInteger('maximum_years')
                ->nullable();

            $table->boolean('registration_enabled')
                ->default(false);

            $table->boolean('renewal_enabled')
                ->default(false);

            $table->boolean('transfer_enabled')
                ->default(false);

            $table->boolean('privacy_supported')
                ->default(false);

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(false);

            $table->timestampTz('synchronised_at')->nullable();

            $table->timestamps();

            $table->unique([
                'domain_registrar_id',
                'extension',
            ]);
        });

        Schema::create('domain_prices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_extension_id')
                ->constrained('domain_extensions')
                ->restrictOnDelete();

            $table->string('environment', 20);
            $table->string('operation', 20);

            $table->unsignedSmallInteger('registration_years');

            $table->string('cost_currency', 3);
            $table->unsignedBigInteger('registrar_cost_minor');

            $table->string('currency', 3)->default('GBP');
            $table->unsignedBigInteger('retail_price_minor');

            $table->boolean('is_active')->default(false);

            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('cost_verified_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index([
                'domain_extension_id',
                'environment',
                'operation',
                'registration_years',
                'is_active',
            ], 'domain_prices_lookup_index');
        });

        Schema::create('domain_promotions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_extension_id')
                ->constrained('domain_extensions')
                ->restrictOnDelete();

            $table->string('environment', 20);
            $table->string('name', 150);
            $table->string('code', 100)->nullable();

            $table->string('discount_type', 20);
            $table->unsignedBigInteger('discount_value');

            $table->string('currency', 3)->default('GBP');

            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');

            $table->boolean('is_active')->default(false);

            $table->timestamps();
        });

        Schema::create('domain_contacts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('first_name');
            $table->text('last_name');
            $table->text('organisation')->nullable();
            $table->text('email');
            $table->text('telephone');

            $table->text('address_line_one');
            $table->text('address_line_two')->nullable();

            $table->text('city');
            $table->text('region')->nullable();
            $table->text('postal_code');

            $table->string('country_code', 2);

            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('domain_registrar_id')
                ->constrained('domain_registrars')
                ->restrictOnDelete();

            $table->foreignId('domain_extension_id')
                ->constrained('domain_extensions')
                ->restrictOnDelete();

            $table->foreignId('domain_contact_id')
                ->constrained('domain_contacts')
                ->restrictOnDelete();

            $table->string('domain_name', 253);
            $table->string('environment', 20);

            $table->string('registrar_domain_id')->nullable();

            $table->string('status', 30)
                ->default('pending_registration');

            $table->boolean('auto_renew')->default(false);
            $table->boolean('privacy_enabled')->default(false);

            $table->timestampTz('registered_at')->nullable();
            $table->timestampTz('expires_at')->nullable();

            $table->timestampTz('last_synchronised_at')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'domain_name',
                'environment',
            ]);

            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('domain_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('action', 150);
            $table->string('entity_type', 100);

            $table->unsignedBigInteger('entity_id')
                ->nullable();

            $table->jsonb('metadata')->nullable();

            $table->timestampTz('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['action', 'created_at']);
        });

        DB::statement("
            ALTER TABLE domain_registrar_credentials
            ADD CONSTRAINT domain_credentials_environment_check
            CHECK (
                environment IN ('sandbox', 'production')
                AND credential_version >= 0
            )
        ");

        DB::statement("
            CREATE UNIQUE INDEX
                domain_single_active_registrar_environment
            ON domain_registrar_credentials
                (domain_registrar_id)
            WHERE is_active = true
        ");

        DB::statement("
            ALTER TABLE domain_extensions
            ADD CONSTRAINT domain_extension_period_check
            CHECK (
                (
                    minimum_years IS NULL
                    AND maximum_years IS NULL
                )
                OR (
                    minimum_years IS NOT NULL
                    AND maximum_years IS NOT NULL
                    AND minimum_years >= 1
                    AND maximum_years >= minimum_years
                )
            )
        ");

        DB::statement("
            ALTER TABLE domain_prices
            ADD CONSTRAINT domain_prices_valid_values
            CHECK (
                environment IN ('sandbox', 'production')
                AND operation IN ('register', 'renew', 'transfer')
                AND registration_years >= 1
                AND registrar_cost_minor >= 0
                AND retail_price_minor >= 0
                AND (
                    ends_at IS NULL
                    OR starts_at IS NULL
                    OR ends_at > starts_at
                )
            )
        ");

        DB::statement("
            ALTER TABLE domain_promotions
            ADD CONSTRAINT domain_promotions_valid_values
            CHECK (
                environment IN ('sandbox', 'production')
                AND discount_type IN ('percentage', 'fixed')
                AND discount_value > 0
                AND (
                    discount_type <> 'percentage'
                    OR discount_value <= 10000
                )
                AND ends_at > starts_at
            )
        ");

        DB::statement("
            ALTER TABLE domains
            ADD CONSTRAINT domains_valid_environment
            CHECK (
                environment IN ('sandbox', 'production')
            )
        ");

        DB::statement("
            ALTER TABLE domains
            ADD CONSTRAINT domains_normalised_name
            CHECK (
                domain_name = lower(domain_name)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_audit_logs');
        Schema::dropIfExists('domains');
        Schema::dropIfExists('domain_contacts');
        Schema::dropIfExists('domain_promotions');
        Schema::dropIfExists('domain_prices');
        Schema::dropIfExists('domain_extensions');
        Schema::dropIfExists('domain_registrar_credentials');
        Schema::dropIfExists('domain_registrars');
    }
};
