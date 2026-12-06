<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class InventoryMovementIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => [
                'nullable',
                'integer',
                'exists:stores,id',
            ],

            'product_variant_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'type' => [
                'nullable',
                'string',
                'max:30',
            ],

            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                ...($this->filled('date_from')
                    ? ['after_or_equal:date_from']
                    : []),
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}
