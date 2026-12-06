<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class StorefrontStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'status_version' => [
                'required',
                'integer',
                'min:0',
            ],

            'reason' => [
                'nullable',
                'string',
                'min:5',
                'max:2000',
            ],

            'status' => ['prohibited'],

            'approved_by' => ['prohibited'],

            'rejected_by' => ['prohibited'],

            'suspended_by' => ['prohibited'],

            'user_id' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge([
                'reason' => trim($this->input('reason')),
            ]);
        }
    }
}
