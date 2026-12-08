<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stores', 'website_type')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('website_type', 30)
                    ->default('ecommerce');
            });
        }

        if (!Schema::hasColumn('stores', 'preferred_template')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('preferred_template', 120)
                    ->nullable();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Automatic rollback disabled to protect business application data.'
        );
    }
};
