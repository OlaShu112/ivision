<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateProductCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }


    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }

    public function rules(): array
    {
        return [

            'name' => [
                'required', 'string', 'min:2', 'max:120',
                'unique:categories,name',
            ],
            'business_category_id' => [
                'required',
                'integer',
                Rule::exists('business_categories', 'id')
                    ->where('is_active', true),
            ],
            'description' => ['nullable', 'string', 'max:255'],

            'id' => ['prohibited'],
            'slug' => ['prohibited'],
            'is_active' => ['prohibited'],
            'archived_at' => ['prohibited'],
            'archived_by' => ['prohibited'],
            'status_version' => ['prohibited'],
            'type' => ['prohibited'],

        ];
    }
}
