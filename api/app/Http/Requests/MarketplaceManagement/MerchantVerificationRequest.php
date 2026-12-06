<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class MerchantVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge([
                'reason' => trim($this->input('reason')),
            ]);
        }
    }

    public function rules(): array
    {
        $operation = $this->route()->getName();

        $rules = [

            'verification_version' => [
                'required',
                'integer',
                'min:0',
            ],

            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
            'merchant_profile_id' => ['prohibited'],
            'verified_by' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'submitted_by' => ['prohibited'],
            'verified_at' => ['prohibited'],
            'submitted_information' => ['prohibited'],
            'evidence_references' => ['prohibited'],
        ];

        if (str_ends_with($operation, '.submit')) {
            $rules['reason'] = ['prohibited'];

            return $rules;
        }

        $rules['version'] = [
            'required',
            'integer',
            'min:0',
        ];

        $rules['reason'] = [
            'required',
            'string',
            'min:10',
            'max:2000',
        ];

        return $rules;
    }
}
