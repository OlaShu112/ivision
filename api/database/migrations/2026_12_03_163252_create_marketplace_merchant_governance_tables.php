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
        | Marketplace Merchant Profiles
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'marketplace_merchant_profiles',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('user_id')
                    ->unique()
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->string('merchant_reference', 50)
                    ->unique();

                $table->string('legal_business_name')
                    ->nullable();

                $table->string(
                    'business_registration_number',
                    100
                )->nullable();

                $table->string('business_email')
                    ->nullable();

                $table->string('business_phone', 50)
                    ->nullable();

                $table->char('country_code', 2)
                    ->nullable();

                $table->enum('status', [
                    'active',
                    'suspended',
                ])->default('active');

                $table->enum('verification_status', [
                    'unverified',
                    'pending',
                    'verified',
                    'rejected',
                ])->default('unverified');

                $table->timestamp('verified_at')
                    ->nullable();

                $table->foreignId('verified_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamp('suspended_at')
                    ->nullable();

                $table->foreignId('suspended_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->text('suspension_reason')
                    ->nullable();

                $table->timestamp('reactivated_at')
                    ->nullable();

                $table->foreignId('reactivated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->unsignedBigInteger('status_version')
                    ->default(0);

                $table->unsignedBigInteger('verification_version')
                    ->default(0);

                $table->timestamps();

                $table->index('status');
                $table->index('verification_status');
                $table->index('country_code');
                $table->index('created_at');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Merchant Verification Applications
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'marketplace_merchant_verifications',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('merchant_profile_id')
                    ->constrained(
                        'marketplace_merchant_profiles'
                    )
                    ->restrictOnDelete();

                $table->string('reference', 50)
                    ->unique();

                $table->enum('status', [
                    'pending',
                    'approved',
                    'rejected',
                    'cancelled',
                ])->default('pending');

                $table->json('submitted_information')
                    ->nullable();

                $table->json('evidence_references')
                    ->nullable();

                $table->text('review_notes')
                    ->nullable();

                $table->text('rejection_reason')
                    ->nullable();

                $table->foreignId('submitted_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamp('submitted_at')
                    ->nullable();

                $table->timestamp('reviewed_at')
                    ->nullable();

                $table->unsignedBigInteger('version')
                    ->default(0);

                $table->timestamps();

                $table->index([
                    'merchant_profile_id',
                    'status',
                ], 'merchant_verification_profile_status_idx');

                $table->index('submitted_at');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Merchant Status History
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'marketplace_merchant_status_history',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('merchant_profile_id')
                    ->constrained(
                        'marketplace_merchant_profiles'
                    )
                    ->restrictOnDelete();

                $table->enum('previous_status', [
                    'active',
                    'suspended',
                ]);

                $table->enum('new_status', [
                    'active',
                    'suspended',
                ]);

                $table->text('reason')
                    ->nullable();

                $table->foreignId('performed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->unsignedBigInteger('status_version');

                $table->timestamp('created_at')
                    ->useCurrent();

                $table->unique([
                    'merchant_profile_id',
                    'status_version',
                ], 'merchant_status_history_version_unique');

                $table->index('created_at');
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'marketplace_merchant_status_history'
        );

        Schema::dropIfExists(
            'marketplace_merchant_verifications'
        );

        Schema::dropIfExists(
            'marketplace_merchant_profiles'
        );
    }
};
