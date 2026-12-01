<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Sessions
    |--------------------------------------------------------------------------
    |
    | Provides employee session tracking, authentication
    | monitoring, expiration and administrative revocation.
    |
    */

    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Migration Safety
        |--------------------------------------------------------------------------
        */

        if (
            Schema::hasTable(
                'platform_employee_sessions'
            )
        ) {
            throw new \RuntimeException(
                'The employee sessions table already exists.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Employee Sessions Table
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_employee_sessions',
            function (Blueprint $table) {

                $table->id();

                $table->uuid('session_uuid')
                    ->unique();

                $table->foreignId('user_id')
                    ->constrained(
                        table: 'users',
                        indexName: 'pes_user_fk'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Laravel Sanctum Authentication
                |--------------------------------------------------------------------------
                */

                $table->foreignId(
                    'personal_access_token_id'
                )
                    ->nullable()
                    ->unique()
                    ->constrained(
                        table: 'personal_access_tokens',
                        indexName: 'pes_token_fk'
                    )
                    ->nullOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Device Information
                |--------------------------------------------------------------------------
                */

                $table->ipAddress('ip_address')
                    ->nullable();

                $table->text('user_agent')
                    ->nullable();

                $table->string('device_name', 150)
                    ->nullable();

                $table->string('browser', 100)
                    ->nullable();

                $table->string(
                    'operating_system',
                    100
                )->nullable();

                /*
                |--------------------------------------------------------------------------
                | Authentication Information
                |--------------------------------------------------------------------------
                |
                | DATETIME columns provide compatibility with
                | MariaDB and avoid implicit TIMESTAMP defaults.
                |
                */

                $table->string(
                    'authentication_method',
                    30
                )->default('password_totp');

                $table->dateTime('mfa_verified_at');

                $table->dateTime('authenticated_at');

                $table->dateTime('last_activity_at');

                $table->dateTime('expires_at');

                /*
                |--------------------------------------------------------------------------
                | Session Revocation
                |--------------------------------------------------------------------------
                */

                $table->dateTime('revoked_at')
                    ->nullable();

                $table->foreignId('revoked_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pes_revoker_fk'
                    )
                    ->restrictOnDelete();

                $table->text('revocation_reason')
                    ->nullable();

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | Session Monitoring Indexes
                |--------------------------------------------------------------------------
                */

                $table->index(
                    [
                        'user_id',
                        'revoked_at',
                        'expires_at',
                    ],
                    'pes_user_active_idx'
                );

                $table->index(
                    'last_activity_at',
                    'pes_activity_idx'
                );

                $table->index(
                    'authenticated_at',
                    'pes_authenticated_idx'
                );

                $table->index(
                    'expires_at',
                    'pes_expiry_idx'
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
            'Employee session records are protected against automatic rollback.'
        );
    }
};