<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MerchantVerificationQueueService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function authorize(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.view'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.verification.view'
        );
    }

    private function baseQuery(): Builder
    {
        return DB::table(
            'marketplace_merchant_verifications as applications'
        )
            ->join(
                'marketplace_merchant_profiles as profiles',
                'profiles.id',
                '=',
                'applications.merchant_profile_id'
            )
            ->join(
                'users as merchants',
                'merchants.id',
                '=',
                'profiles.user_id'
            )
            ->join(
                'stores as storefronts',
                'storefronts.user_id',
                '=',
                'merchants.id'
            )
            ->where('storefronts.is_main', false);
    }

    public function statistics(User $administrator): array
    {
        $this->authorize($administrator);

        $query = $this->baseQuery();

        return [
            'total_applications' =>
                (clone $query)->count(),

            'pending_applications' =>
                (clone $query)
                    ->where('applications.status', 'pending')
                    ->count(),

            'approved_applications' =>
                (clone $query)
                    ->where('applications.status', 'approved')
                    ->count(),

            'rejected_applications' =>
                (clone $query)
                    ->where('applications.status', 'rejected')
                    ->count(),

            'cancelled_applications' =>
                (clone $query)
                    ->where('applications.status', 'cancelled')
                    ->count(),

            'submitted_today' =>
                (clone $query)
                    ->whereDate(
                        'applications.submitted_at',
                        today()
                    )
                    ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->authorize($administrator);

        $query = $this->baseQuery()
            ->leftJoin(
                'users as submitters',
                'submitters.id',
                '=',
                'applications.submitted_by'
            )
            ->leftJoin(
                'users as reviewers',
                'reviewers.id',
                '=',
                'applications.reviewed_by'
            )
            ->select([
                'applications.id',
                'applications.reference',
                'applications.status',
                'applications.submitted_at',
                'applications.reviewed_at',
                'applications.version',

                'profiles.merchant_reference',
                'profiles.verification_status',
                'profiles.verification_version',

                'merchants.id as merchant_id',
                'merchants.name as merchant_name',

                'storefronts.id as store_id',
                'storefronts.name as business_name',
                'storefronts.status as storefront_status',

                'submitters.name as submitted_by_name',
                'reviewers.name as reviewed_by_name',
            ]);

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('applications.reference', 'like', $search)
                    ->orWhere('profiles.merchant_reference', 'like', $search)
                    ->orWhere('merchants.name', 'like', $search)
                    ->orWhere('storefronts.name', 'like', $search);
            });
        }

        if (!empty($filters['status'])) {
            $query->where(
                'applications.status',
                $filters['status']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'applications.submitted_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'applications.submitted_at',
                '<=',
                $filters['date_to']
            );
        }

        $direction = ($filters['sort_direction'] ?? 'desc') === 'asc'
            ? 'asc'
            : 'desc';

        $applications = $query
            ->orderBy('applications.submitted_at', $direction)
            ->orderBy('applications.id', $direction)
            ->paginate(
                min(100, max(1, (int) ($filters['per_page'] ?? 25))),
                ['*'],
                'page',
                (int) ($filters['page'] ?? 1)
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
        ];
    }
}
