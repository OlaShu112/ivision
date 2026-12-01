<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'platform_access_audits',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('administrator_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->string('action', 100);

                $table->string('subject_type', 100);

                $table->unsignedBigInteger('subject_id');

                $table->json('before')->nullable();

                $table->json('after')->nullable();

                $table->string('reason', 500);

                $table->string('ip_address', 45)
                    ->nullable();

                $table->text('user_agent')
                    ->nullable();

                $table->timestamp('created_at')
                    ->useCurrent();

                $table->index([
                    'subject_type',
                    'subject_id',
                ], 'paa_subject_idx');

                $table->index([
                    'administrator_id',
                    'created_at',
                ], 'paa_admin_date_idx');

                $table->index([
                    'action',
                    'created_at',
                ], 'paa_action_date_idx');
            }
        );
    }

    public function down(): void
    {
        throw new LogicException(
            'Access audit records require controlled archival.'
        );
    }
};