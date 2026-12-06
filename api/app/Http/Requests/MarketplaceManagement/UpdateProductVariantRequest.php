<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductVariantRequest extends FormRequest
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
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:120',
                Rule::unique('product_variants', 'sku')
                    ->ignore((int) $this->route('variant')),
            ],

            'size_label' => [
                'sometimes',
                'required',
                'string',
                'max:60',
            ],

            'attributes' => [
                'sometimes',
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

            'product_id' => ['prohibited'],
            'price' => ['prohibited'],
            'stock' => ['prohibited'],
            'size_ml' => ['prohibited'],
            'store_id' => ['prohibited'],
        ];
    }
}
