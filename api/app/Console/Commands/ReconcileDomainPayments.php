<?php

namespace App\Console\Commands;

use App\Models\DomainPayment;
use App\Services\Domains\Payments\DomainPaymentSettlementService;
use Illuminate\Console\Command;
use Throwable;

class ReconcileDomainPayments extends Command
{
    protected $signature = 'domains:reconcile-payments
        {--reference= : Specific domain payment reference}
        {--limit=100 : Maximum payment records to inspect}';

    protected $description =
        'Reconcile existing domain payments against Stripe';

    public function handle(
        DomainPaymentSettlementService $settlement
    ): int {
        $limit = max(
            1,
            min(500, (int) $this->option('limit'))
        );

        $query = DomainPayment::query()
            ->where(
                'stripe_environment',
                app(
                    \App\Services\Domains\Payments\DomainPaymentModeService::class
                )->environment()
            )
            ->whereNotNull('stripe_checkout_session_id');

        if ($reference = $this->option('reference')) {
            $query->where('reference', $reference);
        } else {
            $query->where(function ($query) {
                $query->whereIn('status', [
                    'creating',
                    'pending',
                    'requires_review',
                ])->orWhereIn('reconciliation_status', [
                    'pending',
                    'awaiting_fees',
                ]);
            });
        }

        $payments = $query
            ->orderByRaw('reconciled_at ASC NULLS FIRST')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $successful = 0;
        $failed = 0;

        $this->info('IVISION Domain Payment Reconciliation');
        $this->line('Records selected: ' . $payments->count());

        foreach ($payments as $payment) {
            try {
                $result = $settlement->reconcile(
                    $payment,
                    $payment->stripe_checkout_session_id
                );

                $successful++;

                $this->line(
                    $payment->reference
                    . ' — '
                    . $result['state']
                );

            } catch (Throwable $exception) {
                $failed++;

                DomainPayment::query()
                    ->whereKey($payment->id)
                    ->update([
                        'reconciliation_error' =>
                            'verification_failed',
                        'reconciled_at' => now(),
                    ]);

                $this->error(
                    $payment->reference
                    . ' — verification failed'
                );
            }
        }

        $this->newLine();

        $this->table(
            ['Metric', 'Total'],
            [
                ['Selected', $payments->count()],
                ['Processed', $successful],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
