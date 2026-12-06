<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class InventoryIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'store_id' => [
                'nullable',
                'integer',
                'exists:stores,id',
            ],

            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],

            'stock_status' => [
                'nullable',
                'in:in_stock,low_stock,out_of_stock',
            ],

            'sort_by' => [
                'nullable',
                'in:sku,stock,created_at,updated_at',
            ],

            'sort_direction' => [
                'nullable',
                'in:asc,desc',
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
