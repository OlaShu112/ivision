<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Platform Access Management
    |--------------------------------------------------------------------------
    |
    | Provides the database foundation for internal employee management,
    | custom roles, granular permissions, departments, invitations,
    | role history and access reviews.
    |
    | Existing authentication and platform permissions are preserved.
    |
    */

    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Migration Safety
        |--------------------------------------------------------------------------
        */

        $tables = [
            'platform_departments',
            'platform_staff_profiles',
            'platform_roles',
            'platform_role_permissions',
            'platform_user_roles',
            'platform_user_invitations',
            'platform_role_histories',
            'platform_access_reviews',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                throw new \RuntimeException(
                    "Access Management migration stopped because {$table} already exists."
                );
            }
        }

        if (!Schema::hasTable('users')) {
            throw new \RuntimeException(
                'The existing users table is required.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Platform Departments
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_departments',
            function (Blueprint $table) {
                $table->id();

                $table->string('name', 150)->unique();

                $table->string('slug', 150)->unique();

                $table->string('code', 30)->unique();

                $table->text('description')->nullable();

                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained(
                        table: 'platform_departments',
                        indexName: 'pd_parent_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('manager_id')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pd_manager_fk'
                    )
                    ->restrictOnDelete();

                $table->string('status', 30)
                    ->default('active');

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pd_creator_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pd_updater_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamp('archived_at')
                    ->nullable();

                $table->timestamps();

                $table->index('status');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform Staff Profiles
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_staff_profiles',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->unique()
                    ->constrained(
                        table: 'users',
                        indexName: 'psp_user_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('department_id')
                    ->nullable()
                    ->constrained(
                        table: 'platform_departments',
                        indexName: 'psp_department_fk'
                    )
                    ->restrictOnDelete();

                $table->string('employee_reference', 50)
                    ->unique();

                $table->string('first_name', 100);

                $table->string('last_name', 100);

                $table->string('job_title', 150)
                    ->nullable();

                $table->string('phone', 50)
                    ->nullable();

                $table->string('employment_type', 30)
                    ->default('full_time');

                $table->date('start_date')
                    ->nullable();

                $table->date('end_date')
                    ->nullable();

                $table->string('status', 30)
                    ->default('invited');

                $table->boolean('mfa_required')
                    ->default(true);

                $table->timestamp('activated_at')
                    ->nullable();

                $table->timestamp('suspended_at')
                    ->nullable();

                $table->text('suspension_reason')
                    ->nullable();

                $table->timestamp('archived_at')
                    ->nullable();

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'psp_creator_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'psp_updater_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamps();

                $table->index('status');

                $table->index('employment_type');

                $table->index([
                    'department_id',
                    'status',
                ], 'psp_department_status_idx');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform Roles
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_roles',
            function (Blueprint $table) {
                $table->id();

                $table->string('name', 150)
                    ->unique();

                $table->string('slug', 150)
                    ->unique();

                $table->text('description')
                    ->nullable();

                $table->string('scope', 30)
                    ->default('platform');

                $table->foreignId('department_id')
                    ->nullable()
                    ->constrained(
                        table: 'platform_departments',
                        indexName: 'pr_department_fk'
                    )
                    ->restrictOnDelete();

                $table->string('status', 30)
                    ->default('draft');

                $table->boolean('is_system')
                    ->default(false);

                $table->boolean('is_protected')
                    ->default(false);

                $table->unsignedBigInteger('version')
                    ->default(1);

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pr_creator_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pr_updater_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamp('activated_at')
                    ->nullable();

                $table->timestamp('archived_at')
                    ->nullable();

                $table->timestamps();

                $table->index('status');

                $table->index('scope');

                $table->index([
                    'is_system',
                    'status',
                ], 'pr_system_status_idx');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform Role Permissions
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_role_permissions',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('role_id')
                    ->constrained(
                        table: 'platform_roles',
                        indexName: 'prp_role_fk'
                    )
                    ->restrictOnDelete();

                $table->string('permission', 190);

                $table->foreignId('granted_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'prp_grantor_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamp('granted_at')
                    ->useCurrent();

                $table->timestamps();

                $table->unique([
                    'role_id',
                    'permission',
                ], 'prp_role_permission_unique');

                $table->index('permission');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform User Roles
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_user_roles',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained(
                        table: 'users',
                        indexName: 'pur_user_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('role_id')
                    ->constrained(
                        table: 'platform_roles',
                        indexName: 'pur_role_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('assigned_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pur_assigner_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamp('assigned_at')
                    ->useCurrent();

                $table->timestamp('expires_at')
                    ->nullable();

                $table->timestamp('revoked_at')
                    ->nullable();

                $table->foreignId('revoked_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pur_revoker_fk'
                    )
                    ->restrictOnDelete();

                $table->text('revocation_reason')
                    ->nullable();

                $table->timestamps();

                $table->unique([
                    'user_id',
                    'role_id',
                ], 'pur_user_role_unique');

                $table->index([
                    'user_id',
                    'revoked_at',
                    'expires_at',
                ], 'pur_user_access_idx');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform User Invitations
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_user_invitations',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained(
                        table: 'users',
                        indexName: 'pui_user_fk'
                    )
                    ->restrictOnDelete();

                $table->string('email', 255);

                $table->string('token_hash', 64)
                    ->unique();

                $table->string('status', 30)
                    ->default('pending');

                $table->foreignId('invited_by')
                    ->constrained(
                        table: 'users',
                        indexName: 'pui_inviter_fk'
                    )
                    ->restrictOnDelete();

                $table->timestamp('expires_at');

                $table->timestamp('sent_at')
                    ->nullable();

                $table->timestamp('accepted_at')
                    ->nullable();

                $table->timestamp('revoked_at')
                    ->nullable();

                $table->foreignId('revoked_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'pui_revoker_fk'
                    )
                    ->restrictOnDelete();

                $table->text('revocation_reason')
                    ->nullable();

                $table->timestamps();

                $table->index([
                    'user_id',
                    'status',
                ], 'pui_user_status_idx');

                $table->index('expires_at');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform Role Histories
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_role_histories',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('role_id')
                    ->constrained(
                        table: 'platform_roles',
                        indexName: 'prh_role_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('administrator_id')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'prh_admin_fk'
                    )
                    ->restrictOnDelete();

                $table->string('action', 100);

                $table->unsignedBigInteger('role_version');

                $table->json('before')
                    ->nullable();

                $table->json('after')
                    ->nullable();

                $table->text('reason')
                    ->nullable();

                $table->unsignedInteger(
                    'affected_users'
                )->default(0);

                $table->timestamp('created_at')
                    ->useCurrent();

                $table->index([
                    'role_id',
                    'created_at',
                ], 'prh_role_date_idx');

                $table->index('action');
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Platform Access Reviews
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'platform_access_reviews',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained(
                        table: 'users',
                        indexName: 'par_user_fk'
                    )
                    ->restrictOnDelete();

                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained(
                        table: 'users',
                        indexName: 'par_reviewer_fk'
                    )
                    ->restrictOnDelete();

                $table->string('status', 30)
                    ->default('pending');

                $table->string('outcome', 50)
                    ->nullable();

                $table->json('roles_snapshot')
                    ->nullable();

                $table->json('permissions_snapshot')
                    ->nullable();

                $table->text('notes')
                    ->nullable();

                $table->timestamp('due_at')
                    ->nullable();

                $table->timestamp('completed_at')
                    ->nullable();

                $table->timestamps();

                $table->index([
                    'user_id',
                    'status',
                ], 'par_user_status_idx');

                $table->index('due_at');
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rollback Protection
    |--------------------------------------------------------------------------
    |
    | Access Management records contain security-sensitive employee,
    | role, permission and historical information.
    |
    | Destructive rollback requires a separately reviewed migration.
    |
    */

    public function down(): void
    {
        throw new \RuntimeException(
            'Destructive rollback of IVISION Access Management tables is prohibited.'
        );
    }
};