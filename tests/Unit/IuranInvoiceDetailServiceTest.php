<?php

namespace Tests\Unit;

use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Services\Payments\IuranInvoiceDetailService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class IuranInvoiceDetailServiceTest extends TestCase
{
    public function test_calendar_year_is_grouped_into_the_owner_defined_academic_year(): void
    {
        $service = new IuranInvoiceDetailService();

        $cases = [
            ['2025-01-15', '2024/2025', 'JANUARI - JUNI 2025'],
            ['2025-07-15', '2024/2025', 'JULI - DESEMBER 2025'],
            ['2026-01-15', '2025/2026', 'JANUARI - JUNI 2026'],
        ];

        foreach ($cases as [$dueDate, $academicYear, $label]) {
            $invoice = new PaymentInvoice();
            $invoice->setRawAttributes([
                'description' => 'Iuran Sekolah',
                'due_date' => $dueDate,
            ]);
            $period = $service->periodFor($invoice);

            $this->assertSame($academicYear, $period['academicYear']);
            $this->assertSame($label, $period['label']);
        }
    }

    public function test_invoice_without_a_period_date_keeps_an_explicit_academic_year_label(): void
    {
        $invoice = new PaymentInvoice();
        $invoice->setRawAttributes([
            'description' => 'Iuran Historis',
            'academic_year' => '2025/2026',
        ]);
        $period = (new IuranInvoiceDetailService())->periodFor($invoice);

        $this->assertSame('2025/2026', $period['academicYear']);
        $this->assertSame('unknown', $period['semesterKey']);
        $this->assertSame('PERIODE BELUM TERCATAT - TAHUN AJARAN 2025/2026', $period['label']);
    }

    public function test_payment_summary_uses_paid_transactions_for_partial_invoice(): void
    {
        $invoice = new PaymentInvoice();
        $invoice->setRawAttributes([
            'amount' => 100000,
            'status' => PaymentInvoice::STATUS_UNPAID,
        ]);
        $transaction = new PaymentTransaction();
        $transaction->setRawAttributes([
            'amount' => 25000,
            'status' => PaymentTransaction::STATUS_PAID,
        ]);
        $invoice->setRelation('transactions', new Collection([
            $transaction,
        ]));

        $summary = (new IuranInvoiceDetailService())->paymentSummary($invoice);

        $this->assertSame(25000.0, $summary['paidAmount']);
        $this->assertSame(75000.0, $summary['remainingAmount']);
        $this->assertSame('Sebagian Lunas', $summary['statusLabel']);
    }
}
