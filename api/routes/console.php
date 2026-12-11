<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


/*
|--------------------------------------------------------------------------
| IVISION Domain Payment Reconciliation
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command(
    'domains:reconcile-payments --limit=100'
)
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->when(fn () => config('domain-payments.settlement_ready') === true);



/*
|--------------------------------------------------------------------------
| IVISION Interrupted Domain Fulfilment Monitoring
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command(
    'domains:review-interrupted'
)
    ->everyFiveMinutes()
    ->withoutOverlapping(10);


/*
|--------------------------------------------------------------------------
| IVISION Domain Fulfilment Automation
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command(
    'domains:process-fulfilment --limit=10'
)
    ->everyMinute()
    ->withoutOverlapping(60)
    ->when(fn () =>
        config('domain-fulfilment.scheduler_enabled') === true
    );
