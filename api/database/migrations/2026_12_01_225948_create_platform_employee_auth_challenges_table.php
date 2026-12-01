<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication Challenges
    |--------------------------------------------------------------------------
    |
    | Temporary authentication records issued after
    | successful password verification.
    |
    | These records do not grant administrative access.
    |
    */

    public function up(): void
    {
        if (
            Schema::hasTable(
                'platform_employee_auth_challenges'
            )
        ) {
            throw new \RuntimeException(
                'The employee authentication challenges table already exists.'
            );
        }

        Schema::create(
            'platform_employee_auth_challenges',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('user_id')
                    ->constrained(
                        table: 'users',
                        indexName: 'peac_user_fk'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Authentication Challenge
                |--------------------------------------------------------------------------
                */

                $table->string('token_hash', 64)
                    ->unique();

                $table->string('purpose', 30);

                $table->unsignedSmallInteger(
                    'attempts'
                )->default(0);

                $table->unsignedSmallInteger(
                    'max_attempts'
                )->default(5);

                /*
                |--------------------------------------------------------------------------
                | Request Information
                |--------------------------------------------------------------------------
                */

                $table->ipAddress('ip_address')
                    ->nullable();

                $table->text('user_agent')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Challenge Lifecycle
                |--------------------------------------------------------------------------
                */

                $table->timestamp('expires_at');

                $table->timestamp('consumed_at')
                    ->nullable();

                $table->timestamp('revoked_at')
                    ->nullable();

                $table->text('revocation_reason')
                    ->nullable();

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | Database Indexes
                |--------------------------------------------------------------------------
                */

                $table->index(
                    [
                        'user_id',
                        'purpose',
                    ],
                    'peac_user_purpose_idx'
                );

                $table->index(
                    [
                        'user_id',
                        'consumed_at',
                        'revoked_at',
                        'expires_at',
                    ],
                    'peac_user_active_idx'
                );

                $table->index(
                    'expires_at',
                    'peac_expiry_idx'
                );
            }
        );
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Employee authentication challenge records are protected against automatic rollback.'
        );
    }
};