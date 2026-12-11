<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainPromotion;
use App\Models\DomainAuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DomainPromotionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            DomainPromotion::query()
                ->with('extension')
                ->latest('id')
                ->paginate(25)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePromotion($request);

        $promotion = DB::transaction(function () use (
            $request,
            $validated
        ) {
            $record = new DomainPromotion();

            $record->forceFill([
                ...$validated,
                'currency' => 'GBP',
                'is_active' => false,
            ])->save();

            $this->audit(
                $request,
                $record,
                'domains.promotions.created'
            );

            return $record;
        });

        return response()->json([
            'message' => 'Draft promotion created.',
            'data' => $promotion,
        ], 201);
    }

    public function update(
        Request $request,
        DomainPromotion $promotion
    ): JsonResponse {
        $validated = $this->validatePromotion($request);

        $record = DB::transaction(function () use (
            $request,
            $promotion,
            $validated
        ) {
            $locked = DomainPromotion::query()
                ->lockForUpdate()
                ->findOrFail($promotion->id);

            abort_if(
                $locked->is_active,
                409,
                'Active promotions cannot be edited.'
            );

            $locked->forceFill([
                ...$validated,
                'currency' => 'GBP',
            ])->save();

            $this->audit(
                $request,
                $locked,
                'domains.promotions.updated'
            );

            return $locked;
        });

        return response()->json([
            'message' => 'Promotion updated.',
            'data' => $record,
        ]);
    }

    private function validatePromotion(
        Request $request
    ): array {
        $validated = $request->validate([
            'domain_extension_id' =>
                'required|integer|exists:domain_extensions,id',

            'environment' =>
                'required|in:sandbox,production',

            'name' =>
                'required|string|max:150',

            'code' =>
                'nullable|string|max:100',

            'discount_type' =>
                'required|in:percentage,fixed',

            'discount_value' =>
                'required|integer|min:1|max:100000000',

            'starts_at' =>
                'required|date',

            'ends_at' =>
                'required|date|after:starts_at',

            'is_active' => 'prohibited',
        ]);

        abort_if(
            $validated['discount_type'] === 'percentage'
                && $validated['discount_value'] > 10000,
            422,
            'Percentage discount cannot exceed 100%.'
        );

        unset($validated['is_active']);

        return $validated;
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
                'name' => $promotion->name,
                'environment' => $promotion->environment,
                'discount_type' => $promotion->discount_type,
                'discount_value' => $promotion->discount_value,
            ],
            'created_at' => now(),
        ])->save();
    }
}
