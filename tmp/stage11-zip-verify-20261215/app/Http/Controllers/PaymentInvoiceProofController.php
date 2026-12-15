<?php

namespace App\Http\Controllers;

use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentInvoiceProofController extends Controller
{
    public function __invoke(Request $request, PaymentInvoice $invoice)
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH), 403);
        Gate::authorize('view', $invoice);
        abort_unless(in_array($invoice->status, [
            PaymentInvoice::STATUS_PAID,
            PaymentInvoice::STATUS_UNPAID,
        ], true), 404);

        $invoice->load(['school', 'transactions']);
        $paidTransactions = $invoice->transactions
            ->where('status', PaymentTransaction::STATUS_PAID)
            ->sortByDesc(fn (PaymentTransaction $item): int => $item->transacted_at?->getTimestamp() ?? $item->getKey())
            ->values();
        $transaction = $paidTransactions->first();
        $invoiceAmount = (float) $invoice->amount;
        $transactionPaidAmount = (float) $paidTransactions->sum(fn (PaymentTransaction $item): float => (float) $item->amount);
        $isSettled = $invoice->status === PaymentInvoice::STATUS_PAID
            || $invoice->paid_at !== null
            || $transactionPaidAmount >= $invoiceAmount;
        $paidAmount = $isSettled
            ? $invoiceAmount
            : min($invoiceAmount, max(0.0, $transactionPaidAmount));
        $remainingAmount = $isSettled ? 0.0 : max(0.0, $invoiceAmount - $paidAmount);

        $logoPath = public_path('images/sidikma-header-logo.png');
        $logoData = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;
        $reference = $paidAmount > 0
            ? ($transaction?->gateway_order_id
                ?: $transaction?->midtrans_transaction_id
                ?: $transaction?->legacy_payment_id)
            : null;
        $paidAt = $paidAmount > 0
            ? ($invoice->paid_at ?? $transaction?->transacted_at)
            : null;

        $pdf = Pdf::loadView('payments.invoice-proof', [
            'invoice' => $invoice,
            'transaction' => $transaction,
            'paidAmount' => $paidAmount,
            'remainingAmount' => $remainingAmount,
            'paidAt' => $paidAt,
            'logoData' => $logoData,
            'reference' => $reference,
        ])->setPaper('a5', 'landscape');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bukti-'.$invoice->invoice_number.'.pdf"',
        ]);
    }
}
