<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductCategoryRequest extends FormRequest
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
                'sometimes', 'required', 'string',
                'min:2', 'max:120',
                Rule::unique('categories', 'name')
                    ->ignore((int) $this->route('id')),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'business_category_id' => ['prohibited'],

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
