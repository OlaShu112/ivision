<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StorefrontApprovalService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function authorize(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.stores.view'
        );
    }

    private function query()
    {
        return DB::table('stores')
            ->where('stores.is_main', false);
    }

    public function statistics(User $administrator): array
    {
        $this->authorize($administrator);

        return [
            'total_applications' =>
                $this->query()->count(),

            'pending_applications' =>
                $this->query()
                    ->where('status', 'pending')
                    ->count(),

            'approved_storefronts' =>
                $this->query()
                    ->whereNotNull('approved_at')
                    ->count(),

            'rejected_storefronts' =>
                $this->query()
                    ->where('status', 'rejected')
                    ->count(),

            'submitted_today' =>
                $this->query()
                    ->whereDate('created_at', today())
                    ->count(),

            'approved_this_month' =>
                $this->query()
                    ->whereBetween('approved_at', [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ])
                    ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        array $filters = []
    ): array {
        $this->authorize($administrator);

        $query = $this->query()
            ->leftJoin(
                'users as owners',
                'owners.id',
                '=',
                'stores.user_id'
            )
            ->leftJoin(
                'business_categories',
                'business_categories.id',
                '=',
                'stores.business_category_id'
            )
            ->select([
                'stores.id',
                'stores.name',
                'stores.slug',
                'stores.status',
                'stores.status_version',
                'stores.created_at',
                'stores.approved_at',
                'stores.rejected_at',
                'stores.business_category_id',

                'owners.name as owner_name',
                'owners.email as owner_email',

                'business_categories.name as business_category_name',
            ]);

        $query->where(
            'stores.status',
            $filters['status'] ?? 'pending'
        );

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($query) use ($search) {
                $query
                    ->where('stores.name', 'like', "%{$search}%")
                    ->orWhere('owners.name', 'like', "%{$search}%")
                    ->orWhere('owners.email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['business_category_id'])) {
            $query->where(
                'stores.business_category_id',
                $filters['business_category_id']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'stores.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'stores.created_at',
                '<=',
                $filters['date_to']
            );
        }

        $direction =
            ($filters['sort_direction'] ?? 'asc') === 'desc'
                ? 'desc'
                : 'asc';

        $applications = $query
            ->orderBy('stores.created_at', $direction)
            ->orderBy('stores.id', $direction)
            ->paginate(
                min(
                    100,
                    max(1, (int) ($filters['per_page'] ?? 25))
                )
            );

        return [
            'applications' => $applications->items(),

            'pagination' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'per_page' => $applications->perPage(),
                'total' => $applications->total(),
                'from' => $applications->firstItem(),
                'to' => $applications->lastItem(),
            ],

            'capabilities' => [
                'can_approve' => $this->permissions->has(
                    $administrator,
                    'marketplace.stores.approve'
                ),

                'can_reject' => $this->permissions->has(
                    $administrator,
                    'marketplace.stores.reject'
                ),
            ],
        ];
    }
}
