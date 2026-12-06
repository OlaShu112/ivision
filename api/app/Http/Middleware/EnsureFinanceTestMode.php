<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFinanceTestMode
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $request->validate([
            'livemode' => [
                'sometimes',
                'required',
                'boolean',
            ],
        ]);

        $livemode = $request->boolean(
            'livemode',
            false
        );

        abort_if(
            $livemode &&
            !config('finance.live_operations_enabled', false),
            403,
            'Live financial operations are not enabled.'
        );

        $request->attributes->set(
            'finance_livemode',
            $livemode
        );

        return $next($request);
    }
}
