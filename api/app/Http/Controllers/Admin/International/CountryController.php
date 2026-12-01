<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Currency\CountryManagementService;

class CountryController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | List Countries
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'currency' => ['nullable', 'string', 'size:3'],

            'region' => ['nullable', 'string', 'max:100'],

            'is_active' => ['nullable', 'boolean'],

            'registration_enabled' => [
                'nullable',
                'boolean',
            ],

            'payments_enabled' => [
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

        $query = Country::query()
            ->with('currency');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['currency'])) {
            $currencyCode = strtoupper(
                $filters['currency']
            );

            $query->whereHas(
                'currency',
                fn ($query) =>
                    $query->where('code', $currencyCode)
            );
        }

        if (!empty($filters['region'])) {
            $query->where(
                'region',
                $filters['region']
            );
        }

        foreach ([
            'is_active',
            'registration_enabled',
            'payments_enabled',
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
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json([
            'data' => $result->getCollection()
                ->map(
                    fn (Country $country) =>
                        $this->formatCountry($country)
                ),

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
    | Country Details
    |--------------------------------------------------------------------------
    */

    public function show(Country $country): JsonResponse
    {
        $country->loadMissing('currency');

        return response()->json([
            'data' => $this->formatCountry($country),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format Country Response
    |--------------------------------------------------------------------------
    */

    private function formatCountry(Country $country): array
    {
        return [
            'id' => $country->id,

            'code' => $country->code,

            'name' => $country->name,

            'region' => $country->region,

            'locale' => $country->locale,

            'currency_id' => $country->currency_id,

            'currency' => [
                'code' => $country->currency?->code,

                'name' => $country->currency?->name,

                'symbol' => $country->currency?->symbol,

                'decimal_places' =>
                    $country->currency?->decimal_places,

                'is_active' =>
                    $country->currency?->is_active,
            ],

            'is_active' => $country->is_active,

            'registration_enabled' =>
                $country->registration_enabled,

            'payments_enabled' =>
                $country->payments_enabled,

            'supports_registration' =>
                $country->supportsRegistration(),

            'supports_payments' =>
                $country->supportsPayments(),

            'created_at' =>
                $country->created_at?->toIso8601String(),

            'updated_at' =>
                $country->updated_at?->toIso8601String(),
        ];
    }
/*
|--------------------------------------------------------------------------
| Update Country Configuration
|--------------------------------------------------------------------------
*/

public function update(
    Request $request,
    Country $country,
    CountryManagementService $management
): JsonResponse {
    $updated = $management->update(
        $request->user(),
        $country,
        $request->all()
    );

    return response()->json([
        'message' =>
            'Country configuration updated successfully.',

        'data' => $this->formatCountry(
            $updated->loadMissing('currency')
        ),
    ]);
   }
}