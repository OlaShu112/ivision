<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductCatalogueIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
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
                'min:1',
                'exists:stores,id',
            ],

            'business_category_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:business_categories,id',
            ],

            'category_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:categories,id',
            ],

            'brand_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:brands,id',
            ],

            'approval_status' => [
                'nullable',
                Rule::in([
                    'unreviewed',
                    'pending',
                    'approved',
                    'rejected',
                    'suspended',
                    'archived',
                ]),
            ],

            'publication_status' => [
                'nullable',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],

            'stock_status' => [
                'nullable',
                Rule::in([
                    'in_stock',
                    'low_stock',
                    'out_of_stock',
                    'no_variants',
                ]),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'name',
                    'created_at',
                    'updated_at',
                ]),
            ],

            'sort_direction' => [
                'nullable',
                Rule::in(['asc', 'desc']),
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
