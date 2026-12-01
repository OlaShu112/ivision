<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Services\AccessManagement\InvitationManagementService;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

use Illuminate\Support\Facades\Gate;

use Illuminate\Validation\Rule;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationManagementService $invitations
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Authorisation
    |--------------------------------------------------------------------------
    */

    private function authorizeAction(
        string $action
    ): void {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize(
            'platform.access.invitations.' . $action
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Invitation Register
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {

        $this->authorizeAction('view');

        $filters = $request->validate([

            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'accepted',
                    'expired',
                    'revoked',
                ]),
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

        ]);

        $result = $this->invitations->index(

            $request->user(),

            $filters

        );

        return response()->json([

            'data' => $result->items(),

            'meta' => [

                'current_page' =>
                    $result->currentPage(),

                'last_page' =>
                    $result->lastPage(),

                'per_page' =>
                    $result->perPage(),

                'total' =>
                    $result->total(),

            ],

            'statistics' =>
                $this->invitations->statistics(
                    $request->user()
                ),

            'configuration' => [

                'expiry_hours' => 48,

                'resend_cooldown_minutes' => 5,

                'delivery_enabled' => (bool) config(

                    'access_management.invitations.delivery_enabled',

                    false

                ),

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Invitation
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request
    ): JsonResponse {

        $this->authorizeAction('create');

        $data = $request->validate([

            'user_id' => [

                'required',

                'integer',

                Rule::exists('users', 'id')

                    ->where('role', 'staff'),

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

            'email' => ['prohibited'],

            'token' => ['prohibited'],

            'token_hash' => ['prohibited'],

            'status' => ['prohibited'],

            'invited_by' => ['prohibited'],

            'expires_at' => ['prohibited'],

        ]);

        return response()->json(

            $this->invitations->create(

                $request->user(),

                $data

            ),

            201

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Resend Invitation
    |--------------------------------------------------------------------------
    */

    public function resend(
        Request $request,
        int $invitation
    ): JsonResponse {

        $this->authorizeAction('resend');

        return response()->json(

            $this->invitations->resend(

                $request->user(),

                $invitation

            )

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Invitation
    |--------------------------------------------------------------------------
    */

    public function revoke(
        Request $request,
        int $invitation
    ): JsonResponse {

        $this->authorizeAction('revoke');

        $data = $request->validate([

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

        ]);

        $result = $this->invitations->revoke(

            $request->user(),

            $invitation,

            $data['reason']

        );

        return response()->json([

            'message' =>
                'Employee invitation revoked successfully.',

            'data' => $result,

        ]);
    }
}