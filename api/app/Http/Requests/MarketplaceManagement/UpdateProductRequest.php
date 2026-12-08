<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:160',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            'category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('is_active', true),
            ],

            'weight_kg' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                'max:99999',
            ],

            'attributes' => [
                'sometimes',
                'nullable',
                'array',
                'max:50',
            ],

            'attributes.*' => [
                'nullable',
                'string',
                'max:500',
            ],

            'approval_version' => [
                'required',
                'integer',
                'min:0',
            ],

            'store_id' => ['prohibited'],
            'brand_id' => ['prohibited'],
            'slug' => ['prohibited'],
            'approval_status' => ['prohibited'],
            'approved_by' => ['prohibited'],
            'approved_at' => ['prohibited'],
            'is_active' => ['prohibited'],
            'is_featured' => ['prohibited'],
            'variants' => ['prohibited'],
            'image' => ['prohibited'],
        ];
    }
}
