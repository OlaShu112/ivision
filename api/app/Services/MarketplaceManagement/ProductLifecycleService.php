<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\User;
use App\Models\MarketplaceProductApprovalHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductLifecycleService
{
    private const OPERATIONS = [

        'submit' => [
            'from' => ['unreviewed', 'rejected'],
            'to' => 'pending',
            'permission' => 'update',
        ],

        'approve' => [
            'from' => ['pending'],
            'to' => 'approved',
            'permission' => 'approve',
        ],

        'reject' => [
            'from' => ['pending'],
            'to' => 'rejected',
            'permission' => 'reject',
        ],

        'suspend' => [
            'from' => ['approved'],
            'to' => 'suspended',
            'permission' => 'suspend',
        ],

        'reactivate' => [
            'from' => ['suspended'],
            'to' => 'approved',
            'permission' => 'reactivate',
        ],

        'archive' => [
            'from' => [
                'unreviewed',
                'rejected',
                'suspended',
            ],
            'to' => 'archived',
            'permission' => 'archive',
        ],
    ];

    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    public function transition(
        User $administrator,
        int $productId,
        string $operation,
        array $data
    ): array {
        abort_unless(
            isset(self::OPERATIONS[$operation]),
            404
        );

        $definition = self::OPERATIONS[$operation];

        $this->permissions->authorize(
            $administrator,
            'marketplace.products.view'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.products.' .
                $definition['permission']
        );

        $reason = trim($data['reason'] ?? '');

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' =>
                    'A meaningful administrative reason is required.',
            ]);
        }

        return DB::transaction(function () use (
            $administrator,
            $productId,
            $operation,
            $definition,
            $data,
            $reason
        ) {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            abort_if(
                (int) $product->approval_version !==
                (int) $data['approval_version'],
                409,
                'Product version has changed.'
            );

            abort_unless(
                in_array(
                    $product->approval_status,
                    $definition['from'],
                    true
                ),
                422,
                'This approval transition is not permitted.'
            );

            $previous = $product->approval_status;

            $version = $product->approval_version + 1;

            $changes = [
                'approval_status' => $definition['to'],
                'approval_version' => $version,
            ];

            switch ($operation) {

                case 'submit':
                    abort_unless(
                        $product->variants()->exists(),
                        422,
                        'At least one product variant is required.'
                    );

                    $changes['submitted_at'] = now();
                    break;

                case 'approve':
                    $changes['approved_at'] = now();
                    $changes['approved_by'] = $administrator->id;
                    break;

                case 'reject':
                    $changes['rejected_at'] = now();
                    $changes['rejected_by'] = $administrator->id;
                    $changes['rejection_reason'] = $reason;
                    break;

                case 'suspend':
                    $changes['suspended_at'] = now();
                    $changes['suspended_by'] = $administrator->id;
                    $changes['suspension_reason'] = $reason;
                    break;

                case 'archive':
                    $changes['archived_at'] = now();
                    $changes['archived_by'] = $administrator->id;
                    break;
            }

            $product->forceFill($changes)->save();

            $history = new MarketplaceProductApprovalHistory();

            $history->forceFill([
                'product_id' => $product->id,
                'previous_status' => $previous,
                'new_status' => $definition['to'],
                'reason' => $reason,
                'performed_by' => $administrator->id,
                'approval_version' => $version,
                'created_at' => now(),
            ])->save();

            $this->audit->record(
                'marketplace.product.' . $operation,
                $product->store_id,
                $administrator->id,
                'product',
                $product->id,
                [
                    'previous_status' => $previous,
                    'new_status' => $definition['to'],
                    'status_version' => $version,
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return [
                'product_id' => $product->id,
                'approval_status' => $product->approval_status,
                'approval_version' => $version,
                'is_active' => $product->is_active,
            ];
        });
    }
}
