<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class MerchantStatusRequest extends FormRequest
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
        return [
            'status_version' => [
                'required',
                'integer',
                'min:0',
            ],

            'reason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],

            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
            'store_id' => ['prohibited'],
            'merchant_profile_id' => ['prohibited'],
            'performed_by' => ['prohibited'],
            'suspended_by' => ['prohibited'],
            'suspended_at' => ['prohibited'],
            'reactivated_by' => ['prohibited'],
            'reactivated_at' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'verified_by' => ['prohibited'],
            'charges_enabled' => ['prohibited'],
            'payouts_enabled' => ['prohibited'],
        ];
    }
}
