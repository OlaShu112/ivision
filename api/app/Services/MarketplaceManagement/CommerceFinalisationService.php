<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommerceFinalisationService
{
    public function __construct(
        private MarketplacePermissionService $permissions
    ) {}

    private function authorize(
        User $user,
        string $module,
        string $operation
    ): void {
        $this->permissions->authorize(
            $user,
            "marketplace.{$module}.view"
        );

        $this->permissions->authorize(
            $user,
            "marketplace.{$module}.{$operation}"
        );

        abort_unless(
            config('marketplace.commerce_writes_enabled', false),
            403,
            'Commerce administrative writes are disabled.'
        );
    }

    private function history(
        User $user,
        string $module,
        int $id,
        string $operation,
        array $previous,
        array $current,
        string $reason
    ): void {
        DB::table('marketplace_commerce_histories')->insert([
            'module' => $module,
            'entity_id' => $id,
            'operation' => $operation,
            'previous_values' => json_encode(
                $previous,
                JSON_THROW_ON_ERROR
            ),
            'new_values' => json_encode(
                $current,
                JSON_THROW_ON_ERROR
            ),
            'performed_by' => $user->id,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    public function archivePromotion(
        User $user,
        int $id,
        string $reason
    ): object {
        $this->authorize(
            $user,
            'promotions',
            'archive'
        );

        return DB::transaction(function () use (
            $user, $id, $reason
        ) {
            $coupon = DB::table('coupons')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($coupon, 404);

            abort_unless(
                $coupon->is_active,
                409,
                'Promotion is already inactive.'
            );

            DB::table('coupons')
                ->where('id', $id)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            $this->history(
                $user,
                'promotions',
                $id,
                'archived',
                ['is_active' => true],
                ['is_active' => false],
                $reason
            );

            return DB::table('coupons')
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function completeReturn(
        User $user,
        int $id,
        string $reason
    ): object {
        $this->authorize(
            $user,
            'returns',
            'complete'
        );

        return DB::transaction(function () use (
            $user, $id, $reason
        ) {
            $record = DB::table('order_returns')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            abort_unless(
                $record->status === 'received'
                && $record->received_at,
                409,
                'Only received returns can be completed.'
            );

            DB::table('order_returns')
                ->where('id', $id)
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->history(
                $user,
                'returns',
                $id,
                'completed',
                ['status' => 'received'],
                ['status' => 'completed'],
                $reason
            );

            return DB::table('order_returns')
                ->where('id', $id)
                ->first();
        }, 3);
    }
}
