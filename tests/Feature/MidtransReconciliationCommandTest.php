<?php

namespace Tests\Feature;

use App\Models\Foundation;
use App\Models\MidtransTransaction;
use App\Models\PaymentInvoice;
use App\Models\School;
use App\Models\User;
use App\Services\Payments\MidtransPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MidtransReconciliationCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_lists_pending_midtrans_transactions_without_remote_call(): void
    {
        $transaction = $this->pendingTransaction('midtrans_sandbox');

        $this->artisan('midtrans:reconcile', ['--dry-run' => true])
            ->expectsOutputToContain($transaction->order_id)
            ->assertExitCode(0);
    }

    public function test_command_reconciles_pending_transactions_without_cancellation(): void
    {
        $transaction = $this->pendingTransaction('midtrans_sandbox');
        $service = Mockery::mock(MidtransPaymentService::class);
        $service->expects('reconcilePendingSession')
            ->once()
            ->with($transaction->order_id, false)
            ->andReturn('pending');
        $this->app->instance(MidtransPaymentService::class, $service);

        $this->artisan('midtrans:reconcile')
            ->expectsOutputToContain('pending')
            ->assertExitCode(0);
    }

    private function pendingTransaction(string $source): MidtransTransaction
    {
        $user = User::factory()->create();
        $foundation = Foundation::query()->create(['name' => 'Yayasan Rekonsiliasi', 'code' => 'RECON', 'is_active' => true]);
        $school = School::query()->create(['foundation_id' => $foundation->id, 'name' => 'Madrasah Rekonsiliasi', 'npsn' => '99887766', 'school_level' => 'MI', 'is_active' => true]);
        $invoice = PaymentInvoice::query()->create([
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'user_id' => $user->id,
            'invoice_number' => PaymentInvoice::generateInvoiceNumber(),
            'academic_year' => '2026/2027',
            'description' => 'Uji rekonsiliasi',
            'amount' => 25000,
            'status' => PaymentInvoice::STATUS_UNPAID,
        ]);

        return MidtransTransaction::query()->create([
            'payment_invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => 'SIDIKMA-RECON-'.$source,
            'idempotency_key' => 'SIDIKMA-RECON-'.$source,
            'gross_amount' => '25000.00',
            'transaction_status' => 'pending',
            'source' => $source,
        ]);
    }
}
