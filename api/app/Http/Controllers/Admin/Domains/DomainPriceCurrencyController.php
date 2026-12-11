<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPrice;
use App\Models\DomainAuditLog;
use App\Services\Finance\PlatformCurrencyConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DomainPriceCurrencyController extends Controller
{
    public function update(
        Request $request,
        DomainPrice $price,
        PlatformCurrencyConversionService $conversion
    ) {
        $validated = $request->validate([
            'exchange_rate' => [
                'required',
                'string',
                'regex:/^\d{1,2}(?:\.\d{1,8})?$/D',
            ],
            'source' => [
                'required',
                'string',
                'max:150',
            ],
            'observed_at' => [
                'required',
                'date',
                'before_or_equal:now',
                'after_or_equal:' . now()->subHours(24)->toIso8601String(),
            ],
            'confirmed' => [
                'required',
                'accepted',
            ],
        ]);

        $updated = DB::transaction(function () use (
            $request,
            $price,
            $validated,
            $conversion
        ) {
            $current = DomainPrice::query()
                ->lockForUpdate()
                ->findOrFail($price->id);

            abort_if(
                $current->is_active ||
                $current->starts_at !== null,
                422,
                'Only draft prices can be updated.'
            );

            abort_if(
                !$current->cost_verified_at ||
                $current->cost_verified_at->lt(
                    now()->subHours(24)
                ),
                422,
                'Refresh registrar costs first.'
            );

            try {
                $snapshot = $conversion->convert(
                    $current->registrar_cost_minor,
                    $current->cost_currency,
                    $current->currency,
                    $validated['exchange_rate']
                );
            } catch (InvalidArgumentException $exception) {
                abort(422, $exception->getMessage());
            }

            $snapshot['source'] = $validated['source'];
            $snapshot['observed_at'] = $validated['observed_at'];
            $snapshot['approved_at'] = now()->toIso8601String();
            $snapshot['approved_by'] = $request->user()->id;

            $current->forceFill([
                'exchange_rate' =>
                    $validated['exchange_rate'],

                'converted_cost_minor' =>
                    $snapshot['converted_amount_minor'],

                'exchange_rate_source' =>
                    $validated['source'],

                'exchange_rate_verified_at' =>
                    $validated['observed_at'],

                'exchange_rate_verified_by' =>
                    $request->user()->id,

                'currency_conversion_snapshot' =>
                    $snapshot,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.pricing.currency.approved',
                'entity_type' => 'domain_price',
                'entity_id' => $current->id,
                'metadata' => $snapshot,
                'created_at' => now(),
            ])->save();

            return $current->fresh('extension');
        }, 3);

        return response()->json([
            'message' => 'Currency conversion recorded successfully.',
            'data' => $updated,
        ]);
    }
}
