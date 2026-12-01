<?php

namespace App\Http\Requests\AccessManagement;

use App\Services\AccessManagement\PermissionRegistryService;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Authorisation
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return $this->user() !== null
            && config('access_management.enabled', false)
            && $this->user()->can(
                'platform.access.roles.update'
            );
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
        $registry = app(
            PermissionRegistryService::class
        );

        return [

            'permissions' => [
                'present',
                'array',
                'max:500',
            ],

            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(
                    $registry->assignableKeys()
                ),
            ],

            'version' => [
                'required',
                'integer',
                'min:1',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'confirmed' => [
                'required',
                'accepted',
            ],

            'is_system' => [
                'prohibited',
            ],

            'is_protected' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

        ];
    }

    public function messages(): array
    {
        return [

            'permissions.*.in' =>
                'One or more permissions are unavailable or protected.',

            'version.required' =>
                'The current role version is required.',

            'reason.required' =>
                'Please explain why the role permissions are changing.',

            'confirmed.accepted' =>
                'Please confirm the permission changes.',

        ];
    }
}