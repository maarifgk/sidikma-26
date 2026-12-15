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
        // REC-12 / RCA-012 / DEF-PAYMENT-RECEIPT-002:
        // A receipt is valid only when at least one paid transaction exists.
        $paidTransactions = $invoice->transactions
            ->where('status', PaymentTransaction::STATUS_PAID)
            ->sortByDesc(fn (PaymentTransaction $item): int => $item->transacted_at?->getTimestamp() ?? $item->getKey())
            ->values();
        abort_unless($paidTransactions->isNotEmpty(), 404);
        $transaction = $paidTransactions->first();
        $paidAmount = (float) $paidTransactions->sum(fn (PaymentTransaction $item): float => (float) $item->amount);
        $remainingAmount = max(0.0, (float) $invoice->amount - $paidAmount);

        if ($invoice->status === PaymentInvoice::STATUS_PAID) {
            abort_unless($invoice->paid_at !== null, 404);
        }

        $logoPath = public_path('images/sidikma-header-logo.png');
        $logoData = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;
        $reference = $transaction?->gateway_order_id
            ?: $transaction?->midtrans_transaction_id
            ?: $transaction?->legacy_payment_id;

        $pdf = Pdf::loadView('payments.invoice-proof', [
            'invoice' => $invoice,
            'transaction' => $transaction,
            'paidAmount' => $paidAmount,
            'remainingAmount' => $remainingAmount,
            'logoData' => $logoData,
            'reference' => $reference,
        ])->setPaper('a5', 'landscape');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bukti-'.$invoice->invoice_number.'.pdf"',
        ]);
    }
}
