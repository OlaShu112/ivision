<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class ProductApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'approval_version' => [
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

            'approval_status' => ['prohibited'],
            'approved_by' => ['prohibited'],
            'performed_by' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }
}
