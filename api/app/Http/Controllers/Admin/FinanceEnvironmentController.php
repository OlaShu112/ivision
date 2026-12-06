<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class FinanceEnvironmentController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => [
                'livemode' => (bool) config(
                    'finance.default_livemode',
                    false
                ),

                'live_operations_enabled' => (bool) config(
                    'finance.live_operations_enabled',
                    false
                ),

                'currency' => config(
                    'finance.currency',
                    'gbp'
                ),
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
