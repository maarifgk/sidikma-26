<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$school = new App\Models\School(['name' => 'Fixture Sekolah Aman']);

$cases = [
    ['paid', App\Models\PaymentInvoice::STATUS_PAID, 150000, 150000, 'LUNAS'],
    ['unpaid', App\Models\PaymentInvoice::STATUS_UNPAID, 150000, null, 'BELUM LUNAS'],
    ['partial', App\Models\PaymentInvoice::STATUS_UNPAID, 150000, 100000, 'SEBAGIAN LUNAS'],
];
$only = $argv[1] ?? null;
$cases = array_values(array_filter($cases, static fn (array $case): bool => $only === null || $case[0] === $only));

foreach ($cases as [$name, $status, $amount, $paidAmount, $expectedStatus]) {
    $invoice = new App\Models\PaymentInvoice([
        'invoice_number' => 'FIXTURE-'.strtoupper($name),
        'academic_year' => '2026/2027',
        'description' => 'Iuran Januari - Juni 2026',
        'amount' => $amount,
        'status' => $status,
        'payment_method' => App\Models\PaymentInvoice::METHOD_QRIS,
        'paid_at' => $status === App\Models\PaymentInvoice::STATUS_PAID ? now() : null,
    ]);
    $invoice->setRelation('school', $school);
    $transactions = collect();
    if ($paidAmount !== null) {
        $transaction = new App\Models\PaymentTransaction([
            'amount' => $paidAmount,
            'status' => App\Models\PaymentTransaction::STATUS_PAID,
            'payment_method' => App\Models\PaymentInvoice::METHOD_QRIS,
            'legacy_payment_id' => 'fixture-'.$name,
            'transacted_at' => now(),
        ]);
        $transactions->push($transaction);
    }
    $invoice->setRelation('transactions', $transactions);
    $viewData = [
        'invoice' => $invoice,
        'transaction' => $transactions->first(),
        'paidAmount' => (float) $transactions->sum(fn ($item): float => (float) $item->amount),
        'remainingAmount' => max(0.0, (float) $invoice->amount - (float) $transactions->sum(fn ($item): float => (float) $item->amount)),
        'logoData' => null,
        'reference' => $transactions->first()?->legacy_payment_id,
    ];
    file_put_contents(__DIR__.'/receipt-'.$name.'.html', view('payments.invoice-proof', $viewData)->render());
    $pdf = Barryvdh\DomPDF\Facade\Pdf::loadView('payments.invoice-proof', $viewData)->setPaper('a5', 'landscape');
    file_put_contents(__DIR__.'/receipt-'.$name.'.pdf', $pdf->output());
    echo $name.': '.$expectedStatus.PHP_EOL;
}
