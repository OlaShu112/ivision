<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductApprovalService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly ProductCatalogueService $catalogue
    ) {
    }

    public function index(
        User $administrator,
        array $filters = []
    ): array {
        $filters['approval_status'] =
            $filters['approval_status'] ?? 'pending';

        $filters['sort_direction'] =
            $filters['sort_direction'] ?? 'asc';

        return $this->catalogue->index(
            $administrator,
            $filters
        );
    }

    public function statistics(
        User $administrator
    ): array {
        return $this->catalogue->statistics(
            $administrator
        );
    }

    public function history(
        User $administrator,
        int $productId
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.products.view'
        );

        Product::query()->findOrFail($productId);

        $history = DB::table(
            'marketplace_product_approval_history as history'
        )
            ->leftJoin(
                'users as administrators',
                'administrators.id',
                '=',
                'history.performed_by'
            )
            ->where('history.product_id', $productId)
            ->select([
                'history.id',
                'history.previous_status',
                'history.new_status',
                'history.approval_version',
                'history.created_at',
                'administrators.name as administrator_name',
            ])
            ->orderByDesc('history.approval_version')
            ->paginate(25);

        return [
            'history' => $history->items(),

            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
            ],
        ];
    }
}
