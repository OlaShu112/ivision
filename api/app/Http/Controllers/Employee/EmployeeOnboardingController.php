<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;

use App\Http\Requests\Employee\AcceptInvitationRequest;

use App\Services\AccessManagement\EmployeeOnboardingService;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EmployeeOnboardingController extends Controller
{
    public function __construct(
        private readonly EmployeeOnboardingService $onboarding
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Inspect Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function inspect(
        Request $request
    ): JsonResponse {

        $data = $request->validate([

            'token' => [

                'required',

                'string',

                'size:64',

                'regex:/\A[a-f0-9]{64}\z/',

            ],

        ]);

        return response()

            ->json([

                'data' =>
                    $this->onboarding->inspect(
                        $data['token']
                    ),

            ])

            ->header(
                'Cache-Control',
                'no-store, private'
            )

            ->header(
                'Referrer-Policy',
                'no-referrer'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Accept Employee Invitation
    |--------------------------------------------------------------------------
    */

    public function accept(
        AcceptInvitationRequest $request
    ): JsonResponse {

        $data = $request->validated();

        $result = $this->onboarding->accept(

            $data['token'],

            $data['password']

        );

        return response()

            ->json([

                'message' =>
                    'Your invitation has been accepted and your password has been established successfully.',

                'data' =>
                    $result,

            ])

            ->header(
                'Cache-Control',
                'no-store, private'
            )

            ->header(
                'Referrer-Policy',
                'no-referrer'
            );
    }
}