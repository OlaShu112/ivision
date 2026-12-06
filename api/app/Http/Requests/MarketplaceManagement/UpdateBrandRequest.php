<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends FormRequest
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
                Rule::unique('brands', 'name')
                    ->ignore((int) $this->route('id')),
                'unique:stores,name',
            ],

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
