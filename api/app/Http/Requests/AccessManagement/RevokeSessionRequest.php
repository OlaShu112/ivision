<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class RevokeSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'platform.access.sessions.revoke'
        ) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {

            $this->merge([
                'reason' => trim(
                    $this->input('reason')
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return [

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'administrator_id' => ['prohibited'],

            'revoked_by' => ['prohibited'],

            'revoked_at' => ['prohibited'],

            'personal_access_token_id' => ['prohibited'],

            'status' => ['prohibited'],

        ];
    }
}