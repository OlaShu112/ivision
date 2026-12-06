<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductCategoryIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }


    public function rules(): array
    {
        return [

            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:active,archived'],
            'sort_by' => ['nullable', 'in:id,name,created_at,updated_at'],
            'sort_direction' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],

            'business_category_id' => [
                'nullable', 'integer', 'min:1',
            ],

        ];
    }
}
