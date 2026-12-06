<?php

namespace App\Http\Requests\AccessManagement;

class BulkRevokeSessionsRequest extends RevokeSessionRequest
{
    public function rules(): array
    {
        return array_merge(

            parent::rules(),

            [

                'session_ids' => [
                    'required',
                    'array',
                    'min:1',
                    'max:100',
                ],

                'session_ids.*' => [
                    'required',
                    'integer',
                    'min:1',
                    'distinct',
                    'exists:platform_employee_sessions,id',
                ],

            ]

        );
    }
}