<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainOrder;
use App\Services\Domains\DomainOrderCreationService;
use Illuminate\Http\Request;
use DomainException;

class DomainOrderController extends Controller
{
    public function store(
        Request $request,
        DomainOrderCreationService $orders
    ) {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'basket_reference' => ['required', 'uuid'],
            'contact_id' => ['required', 'integer', 'min:1'],

            'billing_country' => ['required', 'in:GB'],

            'buyer_type' => [
                'required',
                'in:individual,business',
            ],

            'accepted_total_minor' => [
                'required',
                'integer',
                'min:1',
                'max:1000000000',
            ],

            'confirmed' => ['required', 'accepted'],

            'billing' => [
                'required',
                'array:name,organisation,email,address_line_one,address_line_two,city,region,postal_code,country_code',
            ],

            'billing.name' => [
                'required',
                'string',
                'max:200',
            ],

            'billing.organisation' => [
                'required_if:buyer_type,business',
                'nullable',
                'string',
                'max:150',
            ],

            'billing.email' => [
                'required',
                'email:rfc',
                'max:254',
            ],

            'billing.address_line_one' => [
                'required',
                'string',
                'max:200',
            ],

            'billing.address_line_two' => [
                'nullable',
                'string',
                'max:200',
            ],

            'billing.city' => [
                'required',
                'string',
                'max:100',
            ],

            'billing.region' => [
                'nullable',
                'string',
                'max:100',
            ],

            'billing.postal_code' => [
                'required',
                'string',
                'max:30',
            ],

            'billing.country_code' => [
                'required',
                'in:GB',
            ],

            'user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'paid_at' => ['prohibited'],
            'tax_minor' => ['prohibited'],
            'total_minor' => ['prohibited'],
        ]);

        try {
            $order = $orders->create(
                $request->user(),
                $data
            );
        } catch (DomainException $exception) {
            abort(422, $exception->getMessage());
        }

        return response()->json([
            'message' => 'Domain order prepared.',
            'data' => $order,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $orders = DomainOrder::query()
            ->where('user_id', $request->user()->id)
            ->where('environment', 'production')
            ->select([
                'reference',
                'status',
                'currency',
                'subtotal_minor',
                'discount_minor',
                'tax_minor',
                'total_minor',
                'created_at',
                'paid_at',
                'completed_at',
            ])
            ->latest()
            ->paginate(20);

        return response()->json($orders)
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $reference)
    {
        $order = DomainOrder::query()
            ->where('user_id', $request->user()->id)
            ->where('environment', 'production')
            ->where('reference', $reference)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'reference' => $order->reference,
                'status' => $order->status,
                'currency' => $order->currency,
                'subtotal_minor' => $order->subtotal_minor,
                'discount_minor' => $order->discount_minor,
                'tax_minor' => $order->tax_minor,
                'total_minor' => $order->total_minor,

                'items' => $order->items()->get([
                    'domain_name',
                    'registration_years',
                    'renewal_price_minor',
                    'net_minor',
                    'tax_minor',
                    'total_minor',
                    'status',
                ]),

                'payment_enabled' => false,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}
