<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'store_subscriptions',
            function (Blueprint $table) {

                $table->string(
                    'stripe_checkout_session_id',
                    191
                )->nullable()->unique();

                $table->string(
                    'checkout_attempt_key',
                    191
                )->nullable()->unique();

                $table->timestamp(
                    'checkout_attempted_at'
                )->nullable();

                $table->timestamp(
                    'checkout_expires_at'
                )->nullable();
            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'store_subscriptions',
            function (Blueprint $table) {

                $table->dropUnique([
                    'stripe_checkout_session_id'
                ]);

                $table->dropUnique([
                    'checkout_attempt_key'
                ]);

                $table->dropColumn([
                    'stripe_checkout_session_id',
                    'checkout_attempt_key',
                    'checkout_attempted_at',
                    'checkout_expires_at',
                ]);
            }
        );
    }
};
