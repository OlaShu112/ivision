<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }


    public function rules(): array
    {
        return [

            'status_version' => [
                'required', 'integer', 'min:0',
            ],
            'is_active' => ['prohibited'],
            'archived_by' => ['prohibited'],
            'archived_at' => ['prohibited'],

        ];
    }
}
