
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Update Store Status Values
        |--------------------------------------------------------------------------
        */

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE stores
                DROP CONSTRAINT IF EXISTS stores_status_check
            ");

            DB::statement("
                ALTER TABLE stores
                ALTER COLUMN status DROP DEFAULT
            ");

            DB::statement("
                ALTER TABLE stores
                ALTER COLUMN status TYPE VARCHAR(20)
                USING status::text
            ");

            DB::statement("
                ALTER TABLE stores
                ALTER COLUMN status SET DEFAULT 'pending'
            ");

        } elseif (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE stores
                MODIFY COLUMN status
                ENUM(
                    'pending',
                    'active',
                    'suspended',
                    'rejected'
                )
                NOT NULL DEFAULT 'pending'
            ");
        }

        /*
        |--------------------------------------------------------------------------
        | Add Store Approval and Moderation Fields
        |--------------------------------------------------------------------------
        */

        Schema::table('stores', function (Blueprint $table) {

            $table->timestamp('approved_at')
                ->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('rejected_at')
                ->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('rejection_reason')
                ->nullable();

            $table->timestamp('suspended_at')
                ->nullable();

            $table->foreignId('suspended_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('suspension_reason')
                ->nullable();

            $table->unsignedBigInteger('status_version')
                ->default(0);

            $table->index('status');
        });
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Protect Existing Rejected Store Records
        |--------------------------------------------------------------------------
        */

        if (
            DB::table('stores')
                ->where('status', 'rejected')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Cannot roll back while rejected stores exist.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Remove Approval and Moderation Fields
        |--------------------------------------------------------------------------
        */

        Schema::table('stores', function (Blueprint $table) {

            $table->dropForeign(['approved_by']);
            $table->dropForeign(['rejected_by']);
            $table->dropForeign(['suspended_by']);

            $table->dropIndex(['status']);

            $table->dropColumn([
                'approved_at',
                'approved_by',
                'rejected_at',
                'rejected_by',
                'rejection_reason',
                'suspended_at',
                'suspended_by',
                'suspension_reason',
                'status_version',
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Restore Original Status Definition
        |--------------------------------------------------------------------------
        */

        if (DB::getDriverName() === 'pgsql') {

            DB::statement("
                ALTER TABLE stores
                ALTER COLUMN status TYPE VARCHAR(20)
                USING status::text
            ");

            DB::statement("
                ALTER TABLE stores
                ADD CONSTRAINT stores_status_check
                CHECK (
                    status IN (
                        'pending',
                        'active',
                        'suspended'
                    )
                )
            ");

            DB::statement("
                ALTER TABLE stores
                ALTER COLUMN status SET DEFAULT 'pending'
            ");

        } elseif (DB::getDriverName() === 'mysql') {

            DB::statement("
                ALTER TABLE stores
                MODIFY COLUMN status
                ENUM(
                    'pending',
                    'active',
                    'suspended'
                )
                NOT NULL DEFAULT 'pending'
            ");
        }
    }
};
