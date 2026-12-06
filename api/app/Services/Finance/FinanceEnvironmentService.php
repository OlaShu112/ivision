<?php

namespace App\Services\Finance;

use Illuminate\Http\Request;

class FinanceEnvironmentService
{
    public function defaultMode(): bool
    {
        return (bool) config(
            'finance.default_livemode',
            false
        );
    }

    public function liveWritesEnabled(): bool
    {
        return (bool) config(
            'finance.live_operations_enabled',
            false
        );
    }

    public function readMode(Request $request): bool
    {
        $request->validate([
            'livemode' => [
                'sometimes',
                'required',
                'boolean',
            ],
        ]);

        return $request->has('livemode')
            ? $request->boolean('livemode')
            : $this->defaultMode();
    }

    public function writeMode(Request $request): bool
    {
        $request->validate([
            'livemode' => [
                'required',
                'boolean',
            ],
        ]);

        $livemode = $request->boolean('livemode');

        abort_if(
            $livemode && !$this->liveWritesEnabled(),
            403,
            'Live financial write operations are disabled.'
        );

        return $livemode;
    }

    public function status(): array
    {
        return [
            'livemode' => $this->defaultMode(),

            'environment' => $this->defaultMode()
                ? 'live'
                : 'test',

            'live_operations_enabled' =>
                $this->liveWritesEnabled(),
        ];
    }
}
