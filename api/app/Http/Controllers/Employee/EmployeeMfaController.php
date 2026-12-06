<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;

use App\Http\Requests\Employee\ConfirmMfaRequest;
use App\Http\Requests\Employee\VerifyMfaRequest;

use App\Services\AccessManagement\EmployeeMfaService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeMfaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee MFA Controller
    |--------------------------------------------------------------------------
    */

    public function __construct(

        private readonly EmployeeMfaService $mfa

    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Secure MFA Response
    |--------------------------------------------------------------------------
    */

    private function secureResponse(
        array $data,
        int $status = 200
    ): JsonResponse {

        return response()

            ->json([

                'data' => $data,

            ], $status)

            ->withHeaders([

                'Cache-Control' =>
                    'no-store, no-cache, must-revalidate, private',

                'Pragma' => 'no-cache',

                'Expires' => '0',

                'Referrer-Policy' => 'no-referrer',

                'X-Content-Type-Options' => 'nosniff',

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Begin Authenticator Setup
    |--------------------------------------------------------------------------
    */

    public function setup(
        Request $request
    ): JsonResponse {

        $validated = $request->validate([

            'challenge_token' => [

                'required',

                'string',

                'regex:/\A[a-f0-9]{64,128}\z/',

            ],

            'user_id' => ['prohibited'],

            'employee_id' => ['prohibited'],

            'secret' => ['prohibited'],

            'role' => ['prohibited'],

            'permissions' => ['prohibited'],

            'mfa_verified' => ['prohibited'],

        ]);

        $result = $this->mfa->beginSetup(

            $validated['challenge_token']

        );

        return $this->secureResponse(
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Confirm Authenticator Setup
    |--------------------------------------------------------------------------
    */

    public function confirm(
        ConfirmMfaRequest $request
    ): JsonResponse {

        $validated = $request->validated();

        $result = $this->mfa->confirmSetup(

            $validated['challenge_token'],

            $validated['code']

        );

        return $this->secureResponse(
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Employee MFA
    |--------------------------------------------------------------------------
    */

    public function verify(
        VerifyMfaRequest $request
    ): JsonResponse {

        $validated = $request->validated();

        $result = $this->mfa->verify(

            $validated['challenge_token'],

            $validated['code'],

            $validated['method']

        );

        return $this->secureResponse(
            $result
        );
    }
}