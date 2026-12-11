<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Services\Domains\DomainBasketService;
use App\Services\Domains\DomainQuotationService;
use Illuminate\Http\Request;
use DomainException;

class DomainBasketController extends Controller
{
    private function validated(Request $request): array
    {
        return $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
            ],
            'registration_years' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
            'promotion_code' => [
                'nullable',
                'string',
                'max:100',
            ],
            'billing_country' => [
                'required',
                'string',
                'size:2',
            ],
            'buyer_type' => [
                'required',
                'in:individual,business',
            ],
            'price' => ['prohibited'],
            'total_minor' => ['prohibited'],
            'tax_minor' => ['prohibited'],
            'discount_minor' => ['prohibited'],
            'user_id' => ['prohibited'],
        ]);
    }

    public function quote(
        Request $request,
        DomainQuotationService $quotations
    ) {
        $data = $this->validated($request);

        try {
            $quote = $quotations->quote(
                $data['domain'],
                $data['registration_years'],
                $data['promotion_code'] ?? null,
                $data['billing_country'],
                $data['buyer_type']
            );
        } catch (DomainException $exception) {
            abort(422, $exception->getMessage());
        }

        return response()->json([
            'data' => $quote,
        ])->header('Cache-Control', 'no-store');
    }

    public function index(
        Request $request,
        DomainBasketService $basket
    ) {
        return response()->json([
            'data' => $basket->show($request->user()),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(
        Request $request,
        DomainBasketService $basket
    ) {
        $data = $this->validated($request);

        try {
            $result = $basket->add(
                $request->user(),
                $data['domain'],
                $data['registration_years'],
                $data['promotion_code'] ?? null,
                $data['billing_country'],
                $data['buyer_type']
            );
        } catch (DomainException $exception) {
            abort(422, $exception->getMessage());
        }

        return response()->json([
            'message' => 'Domain basket updated.',
            'data' => $result,
        ])->header('Cache-Control', 'no-store');
    }

    public function destroy(
        Request $request,
        int $item,
        DomainBasketService $basket
    ) {
        return response()->json([
            'message' => 'Domain removed from basket.',
            'data' => $basket->remove(
                $request->user(),
                $item
            ),
        ])->header('Cache-Control', 'no-store');
    }
}
