<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Multi-Factor Authentication
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        if (
            Schema::hasTable('platform_employee_mfa')
        ) {
            throw new \RuntimeException(
                'The employee MFA table already exists.'
            );
        }

        Schema::create(
            'platform_employee_mfa',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('user_id')
                    ->unique()
                    ->constrained(
                        table: 'users',
                        indexName: 'pem_user_fk'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Authentication Configuration
                |--------------------------------------------------------------------------
                */

                $table->string('method', 30)
                    ->default('totp');

                $table->text('secret')
                    ->nullable();

                $table->json('recovery_codes')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | MFA Confirmation
                |--------------------------------------------------------------------------
                */

                $table->timestamp('confirmed_at')
                    ->nullable();

                $table->unsignedBigInteger(
                    'last_used_step'
                )->nullable();

                $table->timestamp('last_verified_at')
                    ->nullable();

                $table->timestamp(
                    'recovery_codes_generated_at'
                )->nullable();

                /*
                |--------------------------------------------------------------------------
                | MFA Administration
                |--------------------------------------------------------------------------
                */

                $table->timestamp('disabled_at')
                    ->nullable();

                $table->foreignId('disabled_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pem_disabler_fk'
                    )
                    ->restrictOnDelete();

                $table->text('disabled_reason')
                    ->nullable();

                $table->timestamps();

                $table->index(
                    [
                        'confirmed_at',
                        'disabled_at',
                    ],
                    'pem_status_idx'
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Database Protection
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        throw new \RuntimeException(
            'Employee MFA records are protected against automatic rollback.'
        );
    }
};