<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Services\AccessManagement\AccessOverviewService;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class AccessOverviewController extends Controller
{
    public function __construct(
        private readonly AccessOverviewService $overview
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Access Management Dashboard
    |--------------------------------------------------------------------------
    */

    public function index(): JsonResponse
    {
        abort_unless(
            config(
                'access_management.enabled',
                false
            ),
            403,
            'Access Management is disabled.'
        );

        Gate::authorize(
            'platform.access.overview.view'
        );

        return response()->json([

            'data' => $this->overview->overview(),

        ]);
    }
}