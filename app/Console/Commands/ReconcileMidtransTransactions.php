<?php

namespace App\Console\Commands;

use App\Models\MidtransTransaction;
use App\Services\Payments\MidtransPaymentService;
use Illuminate\Console\Command;
use Throwable;

class ReconcileMidtransTransactions extends Command
{
    protected $signature = 'midtrans:reconcile
        {--limit=100 : Maximum number of pending transactions to inspect}
        {--dry-run : List candidates without calling Midtrans}';

    protected $description = 'Reconcile pending Midtrans transactions without automatic cancellation or token replacement';

    public function handle(MidtransPaymentService $service): int
    {
        $limit = max(1, min((int) $this->option('limit'), 500));
        $transactions = MidtransTransaction::query()
            ->whereIn('source', ['midtrans_sandbox', 'midtrans_production'])
            ->where('transaction_status', 'pending')
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'order_id', 'source']);

        if ($transactions->isEmpty()) {
            $this->info('Tidak ada transaksi Midtrans pending untuk direkonsiliasi.');

            return self::SUCCESS;
        }

        $this->info(sprintf('Memeriksa %d transaksi pending.', $transactions->count()));
        if ($this->option('dry-run')) {
            $transactions->each(fn (MidtransTransaction $transaction) => $this->line(sprintf(
                '[DRY-RUN] #%d %s (%s)',
                $transaction->id,
                $transaction->order_id,
                $transaction->source,
            )));

            return self::SUCCESS;
        }

        $failures = 0;
        foreach ($transactions as $transaction) {
            try {
                $result = $service->reconcilePendingSession($transaction->order_id, false);
                $this->line(sprintf('#%d %s: %s', $transaction->id, $transaction->order_id, $result));
            } catch (Throwable $exception) {
                $failures++;
                report($exception);
                $this->error(sprintf('#%d %s: %s', $transaction->id, $transaction->order_id, $exception->getMessage()));
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
