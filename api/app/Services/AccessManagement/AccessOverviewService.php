<?php

namespace App\Services\AccessManagement;

use App\Models\PlatformStaffProfile;
use App\Models\PlatformRole;
use App\Models\PlatformDepartment;
use App\Models\PlatformUserInvitation;
use App\Models\PlatformAccessReview;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccessOverviewService
{
    public function __construct(
        private readonly PermissionRegistryService $registry
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Access Management Overview
    |--------------------------------------------------------------------------
    */

    public function overview(): array
    {
        $staff = PlatformStaffProfile::query()
            ->whereHas(
                'user',
                fn ($query) =>
                    $query->where('role', 'staff')
            );

        $roles = PlatformRole::query()
            ->where('scope', 'platform');

        $departments = PlatformDepartment::query();

        $invitations = PlatformUserInvitation::query()
            ->whereHas(
                'user',
                fn ($query) =>
                    $query->where('role', 'staff')
            );

        $reviews = PlatformAccessReview::query();

        $auditAvailable = Schema::hasTable(
            'platform_access_audits'
        );

        return [

            /*
            |--------------------------------------------------------------------------
            | Employee Statistics
            |--------------------------------------------------------------------------
            */

            'employees' => [

                'total' => (clone $staff)->count(),

                'active' => (clone $staff)
                    ->where('status', 'active')
                    ->count(),

                'invited' => (clone $staff)
                    ->where('status', 'invited')
                    ->count(),

                'suspended' => (clone $staff)
                    ->where('status', 'suspended')
                    ->count(),

                'archived' => (clone $staff)
                    ->where('status', 'archived')
                    ->count(),

                'mfa_required' => (clone $staff)
                    ->where('status', '!=', 'archived')
                    ->where('mfa_required', true)
                    ->count(),

            ],

            /*
            |--------------------------------------------------------------------------
            | Administrative Role Statistics
            |--------------------------------------------------------------------------
            */

            'roles' => [

                'total' => (clone $roles)->count(),

                'active' => (clone $roles)
                    ->where('status', 'active')
                    ->count(),

                'draft' => (clone $roles)
                    ->where('status', 'draft')
                    ->count(),

                'inactive' => (clone $roles)
                    ->where('status', 'inactive')
                    ->count(),

                'archived' => (clone $roles)
                    ->where('status', 'archived')
                    ->count(),

                'protected' => (clone $roles)
                    ->where(function ($query) {

                        $query
                            ->where('is_system', true)
                            ->orWhere('is_protected', true)
                            ->orWhereIn(
                                'slug',
                                config(
                                    'access_management.roles.protected_slugs',
                                    ['super-administrator']
                                )
                            );

                    })
                    ->count(),

            ],

            /*
            |--------------------------------------------------------------------------
            | Department Statistics
            |--------------------------------------------------------------------------
            */

            'departments' => [

                'total' => (clone $departments)->count(),

                'active' => (clone $departments)
                    ->where('status', 'active')
                    ->count(),

                'archived' => (clone $departments)
                    ->where('status', 'archived')
                    ->count(),

            ],

            /*
            |--------------------------------------------------------------------------
            | Employee Invitation Statistics
            |--------------------------------------------------------------------------
            */

            'invitations' => [

                'total' => (clone $invitations)->count(),

                'pending' => (clone $invitations)
                    ->where('status', 'pending')
                    ->where('expires_at', '>', now())
                    ->count(),

                'accepted' => (clone $invitations)
                    ->where('status', 'accepted')
                    ->count(),

                'expired' => (clone $invitations)
                    ->where(function ($query) {

                        $query
                            ->where('status', 'expired')
                            ->orWhere(function ($query) {

                                $query
                                    ->where('status', 'pending')
                                    ->where(
                                        'expires_at',
                                        '<=',
                                        now()
                                    );

                            });

                    })
                    ->count(),

                'revoked' => (clone $invitations)
                    ->where('status', 'revoked')
                    ->count(),

            ],

            /*
            |--------------------------------------------------------------------------
            | Access Review Statistics
            |--------------------------------------------------------------------------
            */

            'reviews' => [

                'total' => (clone $reviews)->count(),

                'pending' => (clone $reviews)
                    ->where('status', 'pending')
                    ->count(),

                'completed' => (clone $reviews)
                    ->where('status', 'completed')
                    ->count(),

                'overdue' => (clone $reviews)
                    ->where('status', 'pending')
                    ->where('due_at', '<', now())
                    ->count(),

            ],

            /*
            |--------------------------------------------------------------------------
            | Permission Registry
            |--------------------------------------------------------------------------
            */

            'permissions' => $this->registry->statistics(),

            /*
            |--------------------------------------------------------------------------
            | Session Management
            |--------------------------------------------------------------------------
            |
            | Session tracking has not yet been implemented.
            | Null values must not be represented as zero.
            |
            */

            'sessions' => [

                'available' => false,

                'active' => null,

            ],

            /*
            |--------------------------------------------------------------------------
            | Access Audit Statistics
            |--------------------------------------------------------------------------
            */

            'audit' => [

                'available' => $auditAvailable,

                'total' => $auditAvailable
                    ? DB::table('platform_access_audits')
                        ->count()
                    : null,

                'last_24_hours' => $auditAvailable
                    ? DB::table('platform_access_audits')
                        ->where(
                            'created_at',
                            '>=',
                            now()->subDay()
                        )
                        ->count()
                    : null,

            ],

            /*
            |--------------------------------------------------------------------------
            | Security Configuration
            |--------------------------------------------------------------------------
            |
            | Configuration values do not establish that a
            | security control has been fully implemented.
            |
            */

            'security' => [

                'access_management_enabled' => (bool) config(
                    'access_management.enabled',
                    false
                ),

                'staff_access_enabled' => (bool) config(
                    'access_management.staff_access_enabled',
                    false
                ),

                'staff_provisioning_enabled' => (bool) config(
                    'access_management.staff_provisioning_enabled',
                    false
                ),

                'mfa_policy_required' => (bool) config(
                    'access_management.security.require_mfa',
                    true
                ),

                'mfa_enforcement_verified' => false,

                'permission_enforcement_verified' => false,

                'audit_storage_available' => $auditAvailable,

            ],

            'recent_activity' => $this->recentActivity(
                $auditAvailable
            ),

            'generated_at' => now()->toIso8601String(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Recent Administrative Activity
    |--------------------------------------------------------------------------
    */

    private function recentActivity(
        bool $auditAvailable
    ): array {

        $roleActivity = DB::table(
            'platform_role_histories as history'
        )
            ->join(
                'platform_roles as roles',
                'roles.id',
                '=',
                'history.role_id'
            )
            ->leftJoin(
                'users as administrator',
                'administrator.id',
                '=',
                'history.administrator_id'
            )
            ->where('roles.scope', 'platform')
            ->select([
                'history.id',
                'history.action',
                'history.role_id as subject_id',
                'history.administrator_id',
                'administrator.name as administrator_name',
                'history.created_at',
            ])
            ->orderByDesc('history.created_at')
            ->orderByDesc('history.id')
            ->limit(10)
            ->get()
            ->map(function ($event) {

                return [

                    'id' => 'role-' . $event->id,

                    'action' => $event->action,

                    'subject_type' => 'role',

                    'subject_id' => $event->subject_id,

                    'administrator_id' =>
                        $event->administrator_id,

                    'administrator_name' =>
                        $event->administrator_name,

                    'created_at' => $event->created_at,

                ];

            });

        $auditActivity = collect();

        if ($auditAvailable) {

            $auditActivity = DB::table(
                'platform_access_audits as audit'
            )
                ->leftJoin(
                    'users as administrator',
                    'administrator.id',
                    '=',
                    'audit.administrator_id'
                )
                ->select([
                    'audit.id',
                    'audit.action',
                    'audit.subject_type',
                    'audit.subject_id',
                    'audit.administrator_id',
                    'administrator.name as administrator_name',
                    'audit.created_at',
                ])
                ->orderByDesc('audit.created_at')
                ->orderByDesc('audit.id')
                ->limit(10)
                ->get()
                ->map(function ($event) {

                    return [

                        'id' => 'audit-' . $event->id,

                        'action' => $event->action,

                        'subject_type' => $event->subject_type,

                        'subject_id' => $event->subject_id,

                        'administrator_id' =>
                            $event->administrator_id,

                        'administrator_name' =>
                            $event->administrator_name,

                        'created_at' => $event->created_at,

                    ];

                });

        }

        return $roleActivity
            ->concat($auditActivity)
            ->sortByDesc('created_at')
            ->take(10)
            ->values()
            ->all();
    }
}