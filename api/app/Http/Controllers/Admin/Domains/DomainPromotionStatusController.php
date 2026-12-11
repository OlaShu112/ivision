<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPromotion;
use App\Models\DomainExtension;
use App\Models\DomainPrice;
use App\Models\DomainAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainPromotionStatusController extends Controller
{
    public function activate(
        Request $request,
        DomainPromotion $promotion
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $promotion
        ) {
            $extension = DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($promotion->domain_extension_id);

            $current = DomainPromotion::query()
                ->lockForUpdate()
                ->findOrFail($promotion->id);

            abort_if(
                $current->is_active,
                409,
                'This promotion is already enabled.'
            );

            abort_if(
                !$current->starts_at ||
                !$current->ends_at ||
                $current->ends_at->lte(now()) ||
                $current->ends_at->lte($current->starts_at),
                422,
                'The promotional period is invalid or expired.'
            );

            abort_unless(
                $current->currency === 'GBP',
                422,
                'Promotions must be configured in GBP.'
            );

            abort_unless(
                in_array(
                    $current->discount_type,
                    ['percentage', 'fixed'],
                    true
                ),
                422,
                'Unsupported discount type.'
            );

            abort_if(
                $current->discount_value <= 0,
                422,
                'The discount must be greater than zero.'
            );

            abort_if(
                $current->discount_type === 'percentage' &&
                $current->discount_value >= 10000,
                422,
                'The discount must be less than 100%.'
            );

            $prices = DomainPrice::query()
                ->where(
                    'domain_extension_id',
                    $extension->id
                )
                ->where(
                    'environment',
                    $current->environment
                )
                ->where('operation', 'register')
                ->where('currency', 'GBP')
                ->where('is_active', true)
                ->where('starts_at', '<=', now())
                ->where(function ($query) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>', now());
                })
                ->lockForUpdate()
                ->get();

            abort_if(
                $prices->isEmpty(),
                422,
                'An active registration price is required.'
            );

            foreach ($prices as $price) {
                $discount = $current->discount_type === 'percentage'
                    ? intdiv(
                        $price->retail_price_minor *
                        $current->discount_value,
                        10000
                    )
                    : $current->discount_value;

                $cost = $price->cost_currency === 'GBP'
                    ? $price->registrar_cost_minor
                    : $price->converted_cost_minor;

                abort_if(
                    $cost === null,
                    422,
                    'Verified converted registrar costs are required.'
                );

                abort_if(
                    $price->retail_price_minor - $discount <= $cost,
                    422,
                    'The promotion would reduce a registration price below its permitted cost threshold.'
                );

                try {
                    app(
                        \App\Services\Finance\CommercePricingService::class
                    )->approvedQuote(
                        'domain_registration',
                        'GB',
                        'individual',
                        $price->retail_price_minor,
                        1,
                        $discount,
                        $cost
                    );
                } catch (\DomainException $exception) {
                    abort(422, $exception->getMessage());
                }

            }

            $overlap = DomainPromotion::query()
                ->where(
                    'domain_extension_id',
                    $extension->id
                )
                ->where(
                    'environment',
                    $current->environment
                )
                ->where('id', '!=', $current->id)
                ->where('is_active', true)
                ->where('starts_at', '<', $current->ends_at)
                ->where('ends_at', '>', $current->starts_at)
                ->exists();

            abort_if(
                $overlap,
                409,
                'Another promotion overlaps this promotional period.'
            );

            $current->forceFill([
                'is_active' => true,
            ])->save();

            $this->audit(
                $request,
                $current,
                'domains.promotions.activated'
            );

            return $current->fresh('extension');
        }, 3);

        return response()->json([
            'message' => 'Promotion enabled successfully.',
            'data' => $result,
        ]);
    }

    public function deactivate(
        Request $request,
        DomainPromotion $promotion
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $promotion
        ) {
            DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($promotion->domain_extension_id);

            $current = DomainPromotion::query()
                ->lockForUpdate()
                ->findOrFail($promotion->id);

            abort_unless(
                $current->is_active,
                409,
                'This promotion is already disabled.'
            );

            $current->forceFill([
                'is_active' => false,
            ])->save();

            $this->audit(
                $request,
                $current,
                'domains.promotions.deactivated'
            );

            return $current->fresh('extension');
        }, 3);

        return response()->json([
            'message' => 'Promotion disabled successfully.',
            'data' => $result,
        ]);
    }

    private function audit(
        Request $request,
        DomainPromotion $promotion,
        string $action
    ): void {
        $audit = new DomainAuditLog();

        $audit->forceFill([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'domain_promotion',
            'entity_id' => $promotion->id,
            'metadata' => [
                'environment' => $promotion->environment,
                'discount_type' => $promotion->discount_type,
                'discount_value' => $promotion->discount_value,
                'is_active' => $promotion->is_active,
            ],
            'created_at' => now(),
        ])->save();
    }
}
