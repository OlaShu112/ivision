<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPrice;
use App\Models\DomainExtension;
use App\Models\DomainAuditLog;
use App\Services\Domains\DomainRegistrarPricingService;
use App\Services\Domains\Registrars\ActiveRegistrarService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DomainRetailPricingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'environment' => 'nullable|in:sandbox,production',
            'extension_id' => 'nullable|integer',
            'operation' => 'nullable|in:register,renew',
        ]);

        $query = DomainPrice::query()
            ->with('extension')
            ->latest('id');

        foreach ([
            'environment' => 'environment',
            'extension_id' => 'domain_extension_id',
            'operation' => 'operation',
        ] as $parameter => $column) {
            if (isset($validated[$parameter])) {
                $query->where(
                    $column,
                    $validated[$parameter]
                );
            }
        }

        return response()->json(
            $query->paginate(25)
        );
    }

    public function store(
        Request $request,
        ActiveRegistrarService $registrars,
        DomainRegistrarPricingService $pricing
    ): JsonResponse {
        $validated = $request->validate([
            'domain_extension_id' =>
                'required|integer|exists:domain_extensions,id',

            'operation' =>
                'required|in:register,renew',

            'registration_years' =>
                'required|integer|min:1|max:100',

            'retail_price_minor' =>
                'required|integer|min:1|max:100000000',

            'is_active' => 'prohibited',
            'registrar_cost_minor' => 'prohibited',
        ]);

        $credential = $registrars->resolve();

        $extension = DomainExtension::query()
            ->findOrFail(
                $validated['domain_extension_id']
            );

        abort_unless(
            $extension->domain_registrar_id
                === $credential->domain_registrar_id,
            422,
            'Extension does not belong to the active registrar.'
        );

        try {
            $result = $pricing->retrieve(
                $extension->extension
            );
        } catch (RuntimeException $exception) {
            abort(502, 'Registrar pricing is unavailable.');
        }

        abort_unless(
            $result['environment']
                === $credential->environment,
            409,
            'Registrar environment changed.'
        );

        $matches = collect($result['prices'])
            ->where('operation', $validated['operation'])
            ->where(
                'registration_years',
                (int) $validated['registration_years']
            )
            ->values();

        abort_unless(
            $matches->count() === 1,
            422,
            'A unique registrar price could not be verified.'
        );

        $cost = $matches->first();

        abort_if(
            $cost['additional_cost_minor'] === null,
            422,
            'Additional registrar costs require verification.'
        );

        $price = DB::transaction(function () use (
            $validated,
            $credential,
            $extension,
            $cost,
            $request
        ) {
            $record = new DomainPrice();

            $record->forceFill([
                'domain_extension_id' => $extension->id,
                'environment' => $credential->environment,
                'operation' => $validated['operation'],
                'registration_years' =>
                    $validated['registration_years'],

                'cost_currency' =>
                    $cost['cost_currency'],

                'registrar_cost_minor' =>
                    $cost['registrar_cost_minor']
                    + $cost['additional_cost_minor'],

                'currency' => 'GBP',

                'retail_price_minor' =>
                    $validated['retail_price_minor'],

                'is_active' => false,
                'cost_verified_at' => now(),
                'created_by' => $request->user()->id,
            ])->save();

            $this->audit(
                $request,
                $record,
                'domains.pricing.created'
            );

            return $record;
        });

        return response()->json([
            'message' => 'Draft retail price created.',
            'data' => $price,
        ], 201);
    }

    public function update(
        Request $request,
        DomainPrice $price
    ): JsonResponse {
        $validated = $request->validate([
            'retail_price_minor' =>
                'required|integer|min:1|max:100000000',
        ]);

        $record = DB::transaction(function () use (
            $request,
            $price,
            $validated
        ) {
            $locked = DomainPrice::query()
                ->lockForUpdate()
                ->findOrFail($price->id);

            abort_if(
                $locked->is_active || $locked->starts_at,
                409,
                'Published prices cannot be edited. Create a new price.'
            );

            $locked->forceFill([
                'retail_price_minor' =>
                    $validated['retail_price_minor'],
            ])->save();

            $this->audit(
                $request,
                $locked,
                'domains.pricing.updated'
            );

            return $locked;
        });

        return response()->json([
            'message' => 'Draft price updated.',
            'data' => $record,
        ]);
    }

    public function deactivate(
        Request $request,
        DomainPrice $price
    ): JsonResponse {
        DB::transaction(function () use (
            $request,
            $price
        ) {
            $locked = DomainPrice::query()
                ->lockForUpdate()
                ->findOrFail($price->id);

            if (!$locked->is_active) {
                return;
            }

            $locked->forceFill([
                'is_active' => false,
                'ends_at' => now(),
            ])->save();

            $this->audit(
                $request,
                $locked,
                'domains.pricing.deactivated'
            );
        });

        return response()->json([
            'message' => 'Retail price deactivated.',
        ]);
    }

    private function audit(
        Request $request,
        DomainPrice $price,
        string $action
    ): void {
        $audit = new DomainAuditLog();

        $audit->forceFill([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'domain_price',
            'entity_id' => $price->id,
            'metadata' => [
                'environment' => $price->environment,
                'operation' => $price->operation,
                'currency' => $price->currency,
                'retail_price_minor' =>
                    $price->retail_price_minor,
            ],
            'created_at' => now(),
        ])->save();
    }
}
