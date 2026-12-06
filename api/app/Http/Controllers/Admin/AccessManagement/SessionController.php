<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\RevokeSessionRequest;
use App\Http\Requests\AccessManagement\BulkRevokeSessionsRequest;

use App\Services\AccessManagement\SessionManagementService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(
        private readonly SessionManagementService $sessions
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Secure JSON Response
    |--------------------------------------------------------------------------
    */

    private function respond(
        array $data
    ): JsonResponse {

        return response()
            ->json($data)
            ->withHeaders([

                'Cache-Control' =>
                    'no-store, no-cache, private, max-age=0',

                'Pragma' => 'no-cache',

                'Referrer-Policy' => 'no-referrer',

                'X-Content-Type-Options' => 'nosniff',

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Session Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {

        $filters = $request->validate([

            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'status' => [
                'nullable',
                'in:active,expired,inactive,revoked',
            ],

            'user_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'authentication_method' => [
                'nullable',
                'in:password_totp,password_recovery',
            ],

            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:10',
                'max:100',
            ],

        ]);

        if (
            !empty($filters['date_from']) &&
            !empty($filters['date_to'])
        ) {

            abort_if(
                $filters['date_to'] < $filters['date_from'],
                422,
                'The end date must not precede the start date.'
            );
        }

        return $this->respond(

            $this->sessions->index(
                $request->user(),
                $filters
            )

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Session Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request
    ): JsonResponse {

        return $this->respond([

            'data' => $this->sessions->statistics(
                $request->user()
            ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Session Details
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $sessionId
    ): JsonResponse {

        return $this->respond([

            'data' => $this->sessions->show(
                $request->user(),
                $sessionId
            ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Session
    |--------------------------------------------------------------------------
    */

    public function revoke(
        RevokeSessionRequest $request,
        int $sessionId
    ): JsonResponse {

        $result = $this->sessions->revoke(

            $request->user(),

            $sessionId,

            $request->validated('reason')

        );

        return $this->respond([

            'message' => $result['revoked']
                ? 'Employee session revoked successfully.'
                : 'This session has already been revoked.',

            'data' => $result,

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Bulk Revocation
    |--------------------------------------------------------------------------
    */

    public function bulkRevoke(
        BulkRevokeSessionsRequest $request
    ): JsonResponse {

        return $this->respond([

            'message' =>
                'Selected session revocation completed.',

            'data' => $this->sessions->bulkRevoke(

                $request->user(),

                $request->validated('session_ids'),

                $request->validated('reason')

            ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke All Employee Sessions
    |--------------------------------------------------------------------------
    */

    public function revokeEmployeeSessions(
        RevokeSessionRequest $request,
        int $userId
    ): JsonResponse {

        return $this->respond([

            'message' =>
                'Employee session revocation completed.',

            'data' => $this->sessions
                ->revokeEmployeeSessions(

                    $request->user(),

                    $userId,

                    $request->validated('reason')

                ),

        ]);
    }
}