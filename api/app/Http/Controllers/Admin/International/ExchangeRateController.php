<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use App\Services\Currency\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Currency\ExchangeRateManagementService;

class ExchangeRateController extends Controller
{
    public function __construct(
        private readonly ExchangeRateService $exchangeRates
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | List Exchange Rates
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'base_currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            'target_currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            'provider' => [
                'nullable',
                'string',
                'max:100',
            ],

            'is_manual' => [
                'nullable',
                'boolean',
            ],

            'current_only' => [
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

        $query = ExchangeRate::query()
            ->with([
                'baseCurrency',
                'targetCurrency',
            ]);

        if (!empty($filters['base_currency'])) {
            $code = strtoupper(
                $filters['base_currency']
            );

            $query->whereHas(
                'baseCurrency',
                fn ($query) =>
                    $query->where('code', $code)
            );
        }

        if (!empty($filters['target_currency'])) {
            $code = strtoupper(
                $filters['target_currency']
            );

            $query->whereHas(
                'targetCurrency',
                fn ($query) =>
                    $query->where('code', $code)
            );
        }

        if (!empty($filters['provider'])) {
            $query->where(
                'provider',
                $filters['provider']
            );
        }

        if (
            array_key_exists('is_manual', $filters)
            && $filters['is_manual'] !== null
        ) {
            $query->where(
                'is_manual',
                (bool) $filters['is_manual']
            );
        }

        if (!empty($filters['current_only'])) {
            $query->current();
        }

        $result = $query
            ->latestEffective()
            ->paginate($filters['per_page'] ?? 25);

        return response()->json([
            'data' => $result->getCollection()
                ->map(function (ExchangeRate $rate) {
                    return [
                        ...$this->exchangeRates->describe($rate),

                        'source_reference' =>
                            $rate->source_reference,

                        'created_by' =>
                            $rate->created_by,

                        'created_at' =>
                            $rate->created_at?->toIso8601String(),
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
    | Exchange Rate Details
    |--------------------------------------------------------------------------
    */

    public function show(ExchangeRate $rate): JsonResponse
    {
        return response()->json([
            'data' => [
                ...$this->exchangeRates->describe($rate),

                'source_reference' =>
                    $rate->source_reference,

                'created_by' =>
                    $rate->created_by,

                'created_at' =>
                    $rate->created_at?->toIso8601String(),

                'updated_at' =>
                    $rate->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Manual Exchange Rate
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        ExchangeRateManagementService $management
    ): JsonResponse {
        $rate = $management->create(
            $request->user(),
            $request->all()
        );

        return response()->json([
            'message' =>
                'Manual exchange rate recorded successfully.',

            'data' => [
                ...$this->exchangeRates->describe($rate),

                'source_reference' =>
                    $rate->source_reference,

                'created_by' =>
                    $rate->created_by,

                'created_at' =>
                    $rate->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}