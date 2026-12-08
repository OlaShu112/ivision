<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'store_id' => [
                'required',
                'integer',
                Rule::exists('stores', 'id')
                    ->where('status', 'active'),
            ],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('is_active', true),
            ],

            'brand_id' => [
                'nullable',
                'integer',
                'exists:brands,id',
            ],

            'name' => [
                'required',
                'string',
                'min:2',
                'max:160',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'weight_kg' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999',
            ],

            'attributes' => [
                'nullable',
                'array',
                'max:50',
            ],

            'attributes.*' => [
                'nullable',
                'string',
                'max:500',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'variants' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'variants.*' => [
                'array:sku,size_label,price,stock,attributes,low_stock_threshold',
            ],

            'variants.*.sku' => [
                'required',
                'string',
                'max:100',
                'distinct:ignore_case',
                'regex:/^[A-Za-z0-9._-]+$/',
                'unique:product_variants,sku',
            ],

            'variants.*.size_label' => [
                'required',
                'string',
                'max:60',
            ],

            'variants.*.price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:100000',
            ],

            'variants.*.stock' => [
                'required',
                'integer',
                'min:0',
                'max:100000',
            ],

            'variants.*.attributes' => [
                'nullable',
                'array',
                'max:30',
            ],

            'variants.*.attributes.*' => [
                'nullable',
                'string',
                'max:255',
            ],

            'variants.*.low_stock_threshold' => [
                'nullable',
                'integer',
                'min:0',
                'max:100000',
            ],

            'approval_status' => ['prohibited'],
            'approval_version' => ['prohibited'],
            'approved_by' => ['prohibited'],
            'approved_at' => ['prohibited'],
            'is_active' => ['prohibited'],
            'is_featured' => ['prohibited'],
            'slug' => ['prohibited'],
        ];
    }
}
