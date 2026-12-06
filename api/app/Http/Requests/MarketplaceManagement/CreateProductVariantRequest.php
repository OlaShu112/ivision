<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class CreateProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->sku)) {
            $this->merge([
                'sku' => strtoupper(trim($this->sku)),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'sku' => [
                'required',
                'string',
                'max:120',
                'unique:product_variants,sku',
            ],

            'size_label' => [
                'required',
                'string',
                'max:60',
            ],

            'price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],

            'attributes' => [
                'nullable',
                'array',
                'max:30',
            ],

            'attributes.*' => [
                'nullable',
                'string',
                'max:255',
            ],

            'low_stock_threshold' => [
                'sometimes',
                'integer',
                'min:0',
                'max:1000000',
            ],

            'approval_version' => [
                'required',
                'integer',
                'min:0',
            ],

            'stock' => ['prohibited'],
            'size_ml' => ['prohibited'],
            'store_id' => ['prohibited'],
        ];
    }
}
