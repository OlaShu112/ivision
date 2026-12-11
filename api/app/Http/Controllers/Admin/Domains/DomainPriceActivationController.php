<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPrice;
use App\Models\DomainExtension;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainPriceActivationController extends Controller
{
    public function activate(
        Request $request,
        DomainPrice $price
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $activated = DB::transaction(function () use (
            $request,
            $price
        ) {
            $extension = DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($price->domain_extension_id);

            $current = DomainPrice::query()
                ->lockForUpdate()
                ->findOrFail($price->id);

            abort_if(
                $current->is_active,
                409,
                'This price is already active.'
            );

            abort_if(
                $current->starts_at !== null,
                422,
                'Historical prices cannot be reactivated. Create a new price.'
            );

            abort_unless(
                in_array(
                    $current->environment,
                    ['sandbox', 'production'],
                    true
                ),
                422,
                'Invalid registrar environment.'
            );

            abort_unless(
                in_array(
                    $current->operation,
                    ['register', 'renew'],
                    true
                ),
                422,
                'Unsupported pricing operation.'
            );

            abort_unless(
                $current->currency === 'GBP',
                422,
                'Retail prices must be configured in GBP.'
            );

            abort_if(
                $current->retail_price_minor <= 0,
                422,
                'Retail price must be greater than zero.'
            );

            abort_if(
                !$current->cost_verified_at ||
                $current->cost_verified_at->lt(
                    now()->subHours(24)
                ),
                422,
                'Registrar costs must be refreshed before activation.'
            );

            $costMinor = $current->registrar_cost_minor;

            if ($current->cost_currency !== 'GBP') {
                abort_if(
                    !$current->exchange_rate ||
                    $current->converted_cost_minor === null ||
                    !$current->exchange_rate_verified_at ||
                    !$current->exchange_rate_verified_by ||
                    !$current->currency_conversion_snapshot ||
                    $current->exchange_rate_verified_at->lt(
                        now()->subHours(24)
                    ) ||
                    $current->exchange_rate_verified_at->isFuture(),
                    422,
                    'A current approved currency conversion is required.'
                );

                $conversion = app(
                    \App\Services\Finance\PlatformCurrencyConversionService::class
                )->convert(
                    $current->registrar_cost_minor,
                    $current->cost_currency,
                    'GBP',
                    (string) $current->exchange_rate
                );

                abort_if(
                    $conversion['converted_amount_minor'] !==
                        $current->converted_cost_minor,
                    422,
                    'Currency conversion no longer matches registrar costs.'
                );

                $costMinor = $current->converted_cost_minor;
            }

            $product = $current->operation === 'renew'
                ? 'domain_renewal'
                : 'domain_registration';

            try {
                $financialQuote = app(
                    \App\Services\Finance\CommercePricingService::class
                )->approvedQuote(
                    $product,
                    'GB',
                    'individual',
                    $current->retail_price_minor,
                    1,
                    0,
                    $costMinor
                );
            } catch (\DomainException $exception) {
                abort(422, $exception->getMessage());
            }

            abort_if(
                $extension->minimum_years === null ||
                $extension->maximum_years === null ||
                $current->registration_years <
                    $extension->minimum_years ||
                $current->registration_years >
                    $extension->maximum_years,
                422,
                'The registration period is not verified.'
            );

            $credential = DomainRegistrarCredential::query()
                ->where(
                    'domain_registrar_id',
                    $extension->domain_registrar_id
                )
                ->where(
                    'environment',
                    $current->environment
                )
                ->where('status', 'verified')
                ->where('is_active', true)
                ->whereNotNull('verified_at')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $credential,
                422,
                'An active verified registrar is required.'
            );

            $existing = DomainPrice::query()
                ->where(
                    'domain_extension_id',
                    $current->domain_extension_id
                )
                ->where(
                    'environment',
                    $current->environment
                )
                ->where(
                    'operation',
                    $current->operation
                )
                ->where(
                    'registration_years',
                    $current->registration_years
                )
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $effectiveAt = now();

            if ($existing) {
                $existing->forceFill([
                    'is_active' => false,
                    'ends_at' => $effectiveAt,
                ])->save();
            }

            $current->forceFill([
                'is_active' => true,
                'starts_at' => $effectiveAt,
                'ends_at' => null,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.pricing.activated',
                'entity_type' => 'domain_price',
                'entity_id' => $current->id,
                'metadata' => [
                    'environment' => $current->environment,
                    'operation' => $current->operation,
                    'registration_years' =>
                        $current->registration_years,
                    'retail_price_minor' =>
                        $current->retail_price_minor,
                    'currency' => $current->currency,
                    'replaced_price_id' => $existing?->id,
                    'financial_quote' => $financialQuote,

                ],
                'created_at' => $effectiveAt,
            ])->save();

            return $current->fresh('extension');
        }, 3);

        return response()->json([
            'message' => 'Retail price activated successfully.',
            'data' => $activated,
        ]);
    }
}
