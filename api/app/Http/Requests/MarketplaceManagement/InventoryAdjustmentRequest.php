<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => [
                'required',
                'integer',
                'exists:product_variants,id',
            ],

            'type' => [
                'required',
                Rule::in([
                    'stock_received',
                    'stock_correction',
                    'damaged_goods',
                    'lost_stock',
                    'returned_stock',
                    'opening_stock',
                    'manual_adjustment',
                ]),
            ],

            'direction' => [
                'required',
                'in:increase,decrease',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],

            'expected_stock' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'reason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],

            'request_id' => [
                'required',
                'uuid',
            ],

            'store_id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'stock_after' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.min' =>
                'Provide an adjustment reason of at least 10 characters.',

            'quantity.min' =>
                'The adjustment quantity must be greater than zero.',

            'expected_stock.required' =>
                'Refresh the inventory record before adjusting stock.',
        ];
    }
}
