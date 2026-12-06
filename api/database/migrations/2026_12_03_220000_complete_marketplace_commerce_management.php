<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('moderation_status', 20)
                ->default('published')
                ->index();

            $table->timestamp('moderated_at')->nullable();

            $table->foreignId('moderated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedBigInteger('moderation_version')
                ->default(0);
        });

        Schema::create(
            'marketplace_order_cancellation_requests',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('order_id')
                    ->unique()
                    ->constrained('orders')
                    ->restrictOnDelete();

                $table->foreignId('requested_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->string('status', 30)
                    ->default('requested')
                    ->index();

                $table->text('reason');

                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'marketplace_order_cancellation_requests'
        );

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('moderated_by');

            $table->dropColumn([
                'moderation_status',
                'moderated_at',
                'moderation_version',
            ]);
        });
    }
};
