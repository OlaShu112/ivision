<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DuplicateRoleRequest extends FormRequest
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
            && config(
                'access_management.roles.allow_role_duplication',
                false
            )
            && $this->user()->can(
                'platform.access.roles.duplicate'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Validation
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['name', 'reason'] as $field) {

            if (is_string($this->input($field))) {

                $this->merge([
                    $field => trim($this->input($field)),
                ]);
            }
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

            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
                Rule::unique('platform_roles', 'name'),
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

            'permissions' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

            'scope' => [
                'prohibited',
            ],

            'is_system' => [
                'prohibited',
            ],

            'is_protected' => [
                'prohibited',
            ],

            'users' => [
                'prohibited',
            ],

            'assignments' => [
                'prohibited',
            ],

        ];
    }

    public function messages(): array
    {
        return [

            'name.required' =>
                'Please enter a name for the duplicated role.',

            'name.unique' =>
                'A role with this name already exists.',

            'reason.required' =>
                'Please provide a reason for duplicating this role.',

            'confirmed.accepted' =>
                'Please confirm the role duplication.',

        ];
    }
}