<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'marketplace_coupon_reservations',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('coupon_id')
                    ->constrained('coupons')
                    ->restrictOnDelete();

                $table->foreignId('order_id')
                    ->unique()
                    ->constrained('orders')
                    ->restrictOnDelete();

                $table->string('status', 20)
                    ->default('reserved')
                    ->index();

                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'marketplace_coupon_reservations'
        );
    }
};
