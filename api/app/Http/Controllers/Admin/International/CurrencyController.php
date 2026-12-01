<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Services\Currency\CurrencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Currency\CurrencyManagementService;

class CurrencyController extends Controller
{
    public function __construct(
        private readonly CurrencyService $currencies
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | List Currencies
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],

            'is_active' => ['nullable', 'boolean'],

            'payments_enabled' => ['nullable', 'boolean'],

            'automatic_conversion_enabled' => [
                'nullable',
                'boolean',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $query = Currency::query()
            ->withCount('countries');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($query) use ($search) {
                $query->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        foreach ([
            'is_active',
            'payments_enabled',
            'automatic_conversion_enabled',
        ] as $field) {
            if (
                array_key_exists($field, $filters)
                && $filters[$field] !== null
            ) {
                $query->where(
                    $field,
                    (bool) $filters[$field]
                );
            }
        }

        $result = $query
            ->orderBy('code')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json([
            'data' => $result->getCollection()
                ->map(function (Currency $currency) {
                    return [
                        ...$this->currencies->describe($currency),

                        'countries_count' =>
                            $currency->countries_count,

                        'sort_order' =>
                            $currency->sort_order,

                        'created_at' =>
                            $currency->created_at?->toIso8601String(),

                        'updated_at' =>
                            $currency->updated_at?->toIso8601String(),
                    ];
                }),

            'meta' => [
                'current_page' => $result->currentPage(),

                'last_page' => $result->lastPage(),

                'per_page' => $result->perPage(),

                'total' => $result->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Details
    |--------------------------------------------------------------------------
    */

    public function show(Currency $currency): JsonResponse
    {
        $currency->loadCount([
            'countries',
            'subscriptionPrices',
            'outgoingExchangeRates',
            'incomingExchangeRates',
        ]);

        return response()->json([
            'data' => [
                ...$this->currencies->describe($currency),

                'countries_count' =>
                    $currency->countries_count,

                'subscription_prices_count' =>
                    $currency->subscription_prices_count,

                'outgoing_exchange_rates_count' =>
                    $currency->outgoing_exchange_rates_count,

                'incoming_exchange_rates_count' =>
                    $currency->incoming_exchange_rates_count,

                'countries' => $currency->countries()
                    ->orderBy('name')
                    ->get([
                        'id',
                        'code',
                        'name',
                        'currency_id',
                        'is_active',
                        'registration_enabled',
                        'payments_enabled',
                    ]),

                'created_at' =>
                    $currency->created_at?->toIso8601String(),

                'updated_at' =>
                    $currency->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Currency
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Currency $currency,
        CurrencyManagementService $management
    ): JsonResponse {
        $updated = $management->update(
            $request->user(),
            $currency,
            $request->all()
        );

        return response()->json([
            'message' =>
                'Currency configuration updated successfully.',

            'data' => [
                ...$this->currencies->describe($updated),

                'sort_order' =>
                    $updated->sort_order,

                'updated_at' =>
                    $updated->updated_at?->toIso8601String(),
            ],
        ]);
    }
}