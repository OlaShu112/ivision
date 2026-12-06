<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'brands'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('is_active')
                    ->default(true)
                    ->index();

                $table->timestamp('archived_at')
                    ->nullable();

                $table->foreignId('archived_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->unsignedBigInteger('status_version')
                    ->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['brands', 'categories'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('archived_by');

                $table->dropIndex(['is_active']);

                $table->dropColumn([
                    'is_active',
                    'archived_at',
                    'status_version',
                ]);
            });
        }
    }
};
