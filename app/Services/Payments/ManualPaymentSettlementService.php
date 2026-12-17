<?php

namespace App\Services\Payments;

use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ManualPaymentSettlementService
{
    public function __construct(private readonly DatabaseManager $database) {}

    /**
     * Record a verified payment without changing the Midtrans checkout flow.
     * The invoice is locked and the amount is capped at the remaining balance.
     *
     * @param array{amount:numeric, payment_date:string, payment_method:string, reference:string, receipt_path?:string|null, note?:string|null} $data
     */
    public function confirm(PaymentInvoice $invoice, User $actor, array $data): PaymentTransaction
    {
        if (! $actor->isAdminInduk()) {
            throw ValidationException::withMessages(['payment' => 'Konfirmasi pelunasan manual hanya untuk Admin Induk.']);
        }

        return $this->database->transaction(function () use ($invoice, $actor, $data): PaymentTransaction {
            $lockedInvoice = PaymentInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);
            $reference = trim((string) $data['reference']);

            if ($amount <= 0 || $reference === '') {
                throw ValidationException::withMessages(['payment' => 'Nominal dan nomor referensi wajib diisi.']);
            }

            $paidAmount = (float) $lockedInvoice->transactions()
                ->where('status', PaymentTransaction::STATUS_PAID)
                ->sum('amount');
            $remaining = round(max(0, (float) $lockedInvoice->amount - $paidAmount), 2);

            if ($remaining <= 0) {
                throw ValidationException::withMessages(['payment' => 'Tagihan sudah lunas; pembayaran ganda ditolak.']);
            }

            if ($amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan.']);
            }

            $orderId = 'MANUAL-'.$reference;
            if (PaymentTransaction::query()->where('gateway_order_id', $orderId)->exists()) {
                throw ValidationException::withMessages(['reference' => 'Nomor referensi sudah pernah dicatat.']);
            }

            $transaction = PaymentTransaction::query()->create([
                'payment_invoice_id' => $lockedInvoice->getKey(),
                'user_id' => $lockedInvoice->user_id,
                'school_id' => $lockedInvoice->school_id,
                'gateway_order_id' => $orderId,
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'status' => PaymentTransaction::STATUS_PAID,
                'receipt_url' => $data['receipt_path'] ?? null,
                'transacted_at' => $data['payment_date'],
                'legacy_snapshot' => [
                    'source' => 'manual_admin_confirmation',
                    'reference' => $reference,
                    'note' => $data['note'] ?? null,
                    'confirmed_by' => $actor->getKey(),
                    'confirmed_at' => now()->toIso8601String(),
                ],
            ]);

            $newPaidAmount = round($paidAmount + $amount, 2);
            $isFullyPaid = $newPaidAmount >= (float) $lockedInvoice->amount;
            $lockedInvoice->forceFill([
                'status' => $isFullyPaid ? PaymentInvoice::STATUS_PAID : PaymentInvoice::STATUS_UNPAID,
                'paid_at' => $isFullyPaid ? ($data['payment_date'].' '.now()->format('H:i:s')) : null,
            ])->save();

            if (Schema::hasTable('activity_log')) {
                activity('payments')
                    ->causedBy($actor)
                    ->performedOn($lockedInvoice)
                    ->withProperties([
                        'transaction_id' => $transaction->getKey(),
                        'amount' => $amount,
                        'reference' => $reference,
                        'payment_method' => $data['payment_method'],
                        'fully_paid' => $isFullyPaid,
                    ])
                    ->log('Konfirmasi pelunasan manual');
            }

            return $transaction->refresh();
        });
    }
}
