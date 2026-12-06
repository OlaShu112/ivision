<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'marketplace_price_histories',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger(
                    'product_variant_id'
                )->index();

                $table->string('sku');

                $table->decimal('previous_price', 10, 2);
                $table->decimal('new_price', 10, 2);

                $table->foreignId('performed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->text('reason');
                $table->timestamp('created_at');

                $table->index([
                    'product_variant_id',
                    'created_at',
                ]);
            }
        );

        Schema::create(
            'marketplace_commerce_histories',
            function (Blueprint $table) {
                $table->id();

                $table->string('module', 40);
                $table->unsignedBigInteger('entity_id');
                $table->string('operation', 60);

                $table->json('previous_values')->nullable();
                $table->json('new_values')->nullable();

                $table->foreignId('performed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->text('reason');
                $table->timestamp('created_at');

                $table->index([
                    'module',
                    'entity_id',
                    'created_at',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'marketplace_commerce_histories'
        );

        Schema::dropIfExists(
            'marketplace_price_histories'
        );
    }
};
