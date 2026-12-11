<?php

namespace App\Console\Commands;

use App\Models\DomainOrder;
use App\Services\Domains\Fulfilment\DomainTestFulfilmentService;
use Illuminate\Console\Command;
use Throwable;

class SimulateDomainFulfilment extends Command
{
    protected $signature =
        'domains:simulate-fulfilment {reference}';

    protected $description =
        'Simulate fulfilment of a verified Stripe test domain order';

    public function handle(
        DomainTestFulfilmentService $service
    ): int {
        try {
            $order = DomainOrder::query()
                ->where(
                    'reference',
                    $this->argument('reference')
                )
                ->firstOrFail();

            $result = $service->simulate($order->id);

            $this->info(
                'Domain test fulfilment simulation successful.'
            );

            $this->line(
                json_encode(
                    $result,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_SLASHES
                )
            );

            $this->warn(
                'Simulation only. No real domains registered.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {
            $this->error(
                'Simulation could not be completed.'
            );

            return self::FAILURE;
        }
    }
}
