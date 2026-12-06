<?php

namespace App\Services\MarketplaceManagement;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MarketplaceActivityService
{
    /*
    |--------------------------------------------------------------------------
    | Marketplace Activity Query
    |--------------------------------------------------------------------------
    */

    private function baseQuery(): Builder
    {
        return DB::table('audit_logs as activity')
            ->where(
                'activity.action',
                'like',
                'marketplace.%'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Public Activity Fields
    |--------------------------------------------------------------------------
    */

    private function activityQuery(): Builder
    {
        return $this->baseQuery()
            ->leftJoin(
                'users as actor',
                'activity.user_id',
                '=',
                'actor.id'
            )
            ->leftJoin(
                'stores as storefront',
                'activity.store_id',
                '=',
                'storefront.id'
            )
            ->select([
                'activity.id',
                'activity.action',
                'activity.store_id',
                'activity.user_id',
                'activity.entity_type',
                'activity.entity_id',
                'activity.created_at',
                'actor.name as actor_name',
                'actor.role as actor_role',
                'storefront.name as storefront_name',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Activity Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): array
    {
        $query = $this->baseQuery();

        return [
            'total_activities' => (clone $query)
                ->count(),

            'today_activities' => (clone $query)
                ->whereDate(
                    'activity.created_at',
                    today()
                )
                ->count(),

            'administrative_activities' => (clone $query)
                ->join(
                    'users',
                    'activity.user_id',
                    '=',
                    'users.id'
                )
                ->where('users.role', 'admin')
                ->count(),

            'storefront_activities' => (clone $query)
                ->whereNotNull('activity.store_id')
                ->count(),

            'system_activities' => (clone $query)
                ->whereNull('activity.user_id')
                ->count(),

            'this_month_activities' => (clone $query)
                ->whereBetween(
                    'activity.created_at',
                    [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ]
                )
                ->count(),

            'generated_at' => now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Activity Listing
    |--------------------------------------------------------------------------
    */

    public function index(array $filters = []): array
    {
        $query = $this->activityQuery();

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $pattern = '%' . $search . '%';

            $query->where(function (Builder $builder) use ($pattern) {
                $builder
                    ->where(
                        'activity.action',
                        'like',
                        $pattern
                    )
                    ->orWhere(
                        'activity.entity_type',
                        'like',
                        $pattern
                    )
                    ->orWhere(
                        'actor.name',
                        'like',
                        $pattern
                    )
                    ->orWhere(
                        'storefront.name',
                        'like',
                        $pattern
                    );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Activity Filters
        |--------------------------------------------------------------------------
        */

        if (!empty($filters['action'])) {
            $query->where(
                'activity.action',
                $filters['action']
            );
        }

        if (!empty($filters['store_id'])) {
            $query->where(
                'activity.store_id',
                $filters['store_id']
            );
        }

        if (!empty($filters['user_id'])) {
            $query->where(
                'activity.user_id',
                $filters['user_id']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Date Filters
        |--------------------------------------------------------------------------
        */

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'activity.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'activity.created_at',
                '<=',
                $filters['date_to']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Safe Sorting
        |--------------------------------------------------------------------------
        */

        $allowedSorts = [
            'id' => 'activity.id',
            'action' => 'activity.action',
            'created_at' => 'activity.created_at',
        ];

        $sortColumn = $allowedSorts[
            $filters['sort_by'] ?? 'created_at'
        ] ?? 'activity.created_at';

        $direction = ($filters['sort_direction'] ?? 'desc') === 'asc'
            ? 'asc'
            : 'desc';

        $query->orderBy(
            $sortColumn,
            $direction
        );

        if ($sortColumn !== 'activity.id') {
            $query->orderBy(
                'activity.id',
                $direction
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $perPage = min(
            100,
            max(
                1,
                (int) ($filters['per_page'] ?? 25)
            )
        );

        $activities = $query->paginate(
            $perPage,
            ['*'],
            'page',
            max(1, (int) ($filters['page'] ?? 1))
        );

        return [
            'activities' => $activities->items(),

            'pagination' => [
                'current_page' => $activities->currentPage(),
                'last_page' => $activities->lastPage(),
                'per_page' => $activities->perPage(),
                'total' => $activities->total(),
                'from' => $activities->firstItem(),
                'to' => $activities->lastItem(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Activity
    |--------------------------------------------------------------------------
    */

    public function show(int $id): object
    {
        $activity = $this->activityQuery()
            ->where('activity.id', $id)
            ->first();

        abort_if(
            !$activity,
            404,
            'Marketplace activity not found.'
        );

        return $activity;
    }

    /*
    |--------------------------------------------------------------------------
    | Available Activity Types
    |--------------------------------------------------------------------------
    */

    public function activityTypes(): array
    {
        return $this->baseQuery()
            ->select('activity.action')
            ->distinct()
            ->orderBy('activity.action')
            ->pluck('activity.action')
            ->values()
            ->all();
    }
}
