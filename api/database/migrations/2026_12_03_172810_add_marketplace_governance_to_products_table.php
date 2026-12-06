<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->enum('approval_status', [
                'unreviewed',
                'pending',
                'approved',
                'rejected',
                'suspended',
                'archived',
            ])->default('unreviewed')->index();

            $table->timestamp('submitted_at')->nullable();

            $table->timestamp('approved_at')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('rejected_at')->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('rejection_reason')->nullable();

            $table->timestamp('suspended_at')->nullable();

            $table->foreignId('suspended_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('suspension_reason')->nullable();

            $table->timestamp('archived_at')->nullable();

            $table->foreignId('archived_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedBigInteger('approval_version')
                ->default(0);

            $table->index(
                ['store_id', 'approval_status'],
                'products_store_approval_idx'
            );
        });

        Schema::create(
            'marketplace_product_approval_history',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();

                $table->string('previous_status', 30);

                $table->string('new_status', 30);

                $table->text('reason')->nullable();

                $table->foreignId('performed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->unsignedBigInteger('approval_version');

                $table->timestamp('created_at')->useCurrent();

                $table->unique(
                    ['product_id', 'approval_version'],
                    'product_approval_history_version_unique'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'marketplace_product_approval_history'
        );

        Schema::table('products', function (Blueprint $table) {

            $table->dropIndex('products_store_approval_idx');

            $table->dropIndex(['approval_status']);

            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropConstrainedForeignId('archived_by');

            $table->dropColumn([
                'approval_status',
                'submitted_at',
                'approved_at',
                'rejected_at',
                'rejection_reason',
                'suspended_at',
                'suspension_reason',
                'archived_at',
                'approval_version',
            ]);
        });
    }
};
