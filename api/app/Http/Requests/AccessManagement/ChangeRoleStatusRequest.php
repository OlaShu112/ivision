<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class ChangeRoleStatusRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Role Lifecycle Authorisation
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $ability = match ($this->route()?->getName()) {

            'admin.access.roles.activate' =>
                'platform.access.roles.activate',

            'admin.access.roles.deactivate' =>
                'platform.access.roles.deactivate',

            'admin.access.roles.archive' =>
                'platform.access.roles.archive',

            default => null,
        };

        return $ability !== null
            && $this->user() !== null
            && config('access_management.enabled', false)
            && $this->user()->can($ability);
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Validation
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {

            $this->merge([
                'reason' => trim($this->input('reason')),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Rules
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'version' => [
                'required',
                'integer',
                'min:1',
            ],

            'confirmed' => [
                'required',
                'accepted',
            ],

            'status' => [
                'prohibited',
            ],

            'is_system' => [
                'prohibited',
            ],

            'is_protected' => [
                'prohibited',
            ],

            'permissions' => [
                'prohibited',
            ],

        ];
    }

    public function messages(): array
    {
        return [

            'reason.required' =>
                'Please provide a reason for changing the role status.',

            'version.required' =>
                'The current role version is required.',

            'confirmed.accepted' =>
                'Please confirm the requested role status change.',

        ];
    }
}