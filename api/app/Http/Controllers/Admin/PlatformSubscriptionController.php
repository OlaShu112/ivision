<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\StoreSubscription;
use App\Services\AccessManagement\SuperAdministratorService;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlatformSubscriptionController extends Controller
{
    public function __construct(
        private readonly SuperAdministratorService $administrators,
        private readonly AuditService $audit
    ) {
    }

    private function authorizeAdministrator(Request $request): void
    {
        abort_unless($request->user(), 401);

        $this->administrators->authorize(
            $request->user()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Overview
    |--------------------------------------------------------------------------
    */

    public function overview(Request $request): JsonResponse
    {
        $this->authorizeAdministrator($request);

        return response()->json([
            'success' => true,
            'statistics' => [
                'total_plans' => SubscriptionPlan::count(),
                'active_plans' => SubscriptionPlan::active()->count(),
                'inactive_plans' => SubscriptionPlan::where(
                    'is_active', false
                )->count(),
                'total_subscriptions' => StoreSubscription::count(),
                'active_subscriptions' => StoreSubscription::where(
                    'status', 'active'
                )->count(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Catalogue
    |--------------------------------------------------------------------------
    */

    public function plans(Request $request): JsonResponse
    {
        $this->authorizeAdministrator($request);

        $filters = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return response()->json([
            'success' => true,
            'plans' => SubscriptionPlan::query()
                ->orderBy('monthly_price_minor')
                ->orderBy('id')
                ->paginate($filters['per_page'] ?? 20),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Subscription Plan
    |--------------------------------------------------------------------------
    */

    public function storePlan(Request $request): JsonResponse
    {
        $this->authorizeAdministrator($request);

        $data = $this->validatePlan($request);

        $plan = DB::transaction(function () use ($request, $data) {

            $plan = SubscriptionPlan::create($data);

            $this->audit->record(
                'subscription.plan.created',
                null,
                $request->user()->id,
                'subscription_plan',
                $plan->id,
                ['new_values' => $plan->toArray()]
            );

            return $plan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Subscription plan created successfully.',
            'data' => $plan,
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | View Subscription Plan
    |--------------------------------------------------------------------------
    */

    public function showPlan(
        Request $request,
        SubscriptionPlan $plan
    ): JsonResponse {
        $this->authorizeAdministrator($request);

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Subscription Plan
    |--------------------------------------------------------------------------
    */

    public function updatePlan(
        Request $request,
        SubscriptionPlan $plan
    ): JsonResponse {
        $this->authorizeAdministrator($request);

        $data = $this->validatePlan($request, $plan);

        $updated = DB::transaction(function () use (
            $request,
            $plan,
            $data
        ) {
            $record = SubscriptionPlan::query()
                ->lockForUpdate()
                ->findOrFail($plan->id);

            $previous = $record->toArray();

            $record->fill($data);

            if ($record->isDirty([
                'monthly_price_minor',
                'annual_price_minor',
                'currency',
            ])) {
                abort_if(
                    $record->stripe_monthly_price_id ||
                    $record->stripe_annual_price_id ||
                    $record->subscriptions()->exists() ||
                    $record->regionalPrices()->exists() ||
                    $record->offers()->exists(),
                    409,
                    'This plan has linked commercial records. '
                    . 'Its pricing requires coordinated updating.'
                );
            }

            $record->save();

            $this->audit->record(
                'subscription.plan.updated',
                null,
                $request->user()->id,
                'subscription_plan',
                $record->id,
                [
                    'previous_values' => $previous,
                    'new_values' => $record->toArray(),
                ]
            );

            return $record;
        });

        return response()->json([
            'success' => true,
            'message' => 'Subscription plan updated successfully.',
            'data' => $updated,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Activate or Deactivate Subscription Plan
    |--------------------------------------------------------------------------
    */

    public function updatePlanStatus(
        Request $request,
        SubscriptionPlan $plan
    ): JsonResponse {
        $this->authorizeAdministrator($request);

        $data = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $updated = DB::transaction(function () use (
            $request,
            $plan,
            $data
        ) {
            $record = SubscriptionPlan::query()
                ->lockForUpdate()
                ->findOrFail($plan->id);

            $previous = $record->is_active;

            $record->update([
                'is_active' => $data['is_active'],
            ]);

            $this->audit->record(
                'subscription.plan.status_updated',
                null,
                $request->user()->id,
                'subscription_plan',
                $record->id,
                [
                    'previous_status' => $previous,
                    'new_status' => $record->is_active,
                ]
            );

            return $record;
        });

        return response()->json([
            'success' => true,
            'message' => 'Subscription plan status updated.',
            'data' => $updated,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Subscriptions
    |--------------------------------------------------------------------------
    */

    public function subscriptions(Request $request): JsonResponse
    {
        $this->authorizeAdministrator($request);

        $filters = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return response()->json([
            'success' => true,
            'subscriptions' => StoreSubscription::query()
                ->latest('id')
                ->paginate($filters['per_page'] ?? 20),
        ]);
    }

    public function showSubscription(
        Request $request,
        StoreSubscription $subscription
    ): JsonResponse {
        $this->authorizeAdministrator($request);

        return response()->json([
            'success' => true,
            'data' => $subscription,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Validation
    |--------------------------------------------------------------------------
    */

    private function validatePlan(
        Request $request,
        ?SubscriptionPlan $plan = null
    ): array {
        $uniqueSlug = Rule::unique(
            'subscription_plans',
            'slug'
        );

        if ($plan) {
            $uniqueSlug->ignore($plan->id);
        }

        return $request->validate([
            'name' => 'required|string|max:150',

            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $uniqueSlug,
            ],

            'description' => 'nullable|string|max:5000',

            'monthly_price_minor' =>
                'required|integer|min:0|max:99999999',

            'annual_price_minor' =>
                'required|integer|min:0|max:99999999',

            'currency' => 'required|in:gbp',

            'product_limit' =>
                'nullable|integer|min:0|max:2147483647',

            'storage_limit_bytes' =>
                'nullable|integer|min:0',

            'ai_monthly_limit' =>
                'nullable|integer|min:0|max:2147483647',

            'features' => 'nullable|array|max:50',

            'features.*' => 'required|string|max:255',

            'is_active' => 'required|boolean',
        ]);
    }
}
