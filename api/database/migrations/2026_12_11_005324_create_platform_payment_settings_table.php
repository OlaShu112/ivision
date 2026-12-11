<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_payment_settings', function (Blueprint $table) {

            $table->id();

            $table->string('provider', 30)->default('stripe');

            $table->string('environment', 10)->default('test');

            $table->text('publishable_key')->nullable();

            $table->text('secret_key')->nullable();

            $table->text('webhook_secret')->nullable();

            $table->string('stripe_account_id')->nullable();

            $table->string('currency', 3)->default('GBP');

            $table->string('status', 30)->default('not_configured');

            $table->boolean('is_active')->default(false);

            $table->unsignedBigInteger('credential_version')->default(0);

            $table->timestamp('verified_at')->nullable();

            $table->timestamp('credentials_rotated_at')->nullable();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['provider', 'environment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_payment_settings');
    }
};
