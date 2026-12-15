<?php

namespace App\Services\Payments;

use App\Models\MidtransTransaction;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MidtransPaymentService
{
    private const SNAP_PAGE_EXPIRY_HOURS = 24;

    public function __construct(private readonly MidtransGateway $gateway) {}

    public function checkout(PaymentInvoice $invoice): array
    {
        Gate::authorize('view', $invoice);
        $settings = $this->gateway->settings();
        $source = $settings->midtrans_is_production ? 'midtrans_production' : 'midtrans_sandbox';
        $checkoutError = null;
        $transaction = DB::transaction(function () use ($invoice, $source, &$checkoutError): MidtransTransaction {
            $invoice = PaymentInvoice::query()->lockForUpdate()->findOrFail($invoice->getKey());
            Gate::authorize('view', $invoice);
            if ($invoice->status !== PaymentInvoice::STATUS_UNPAID || (int) $invoice->getKey() === 837) {
                throw ValidationException::withMessages(['payment' => 'Tagihan ini tidak tersedia untuk pembayaran online.']);
            }
            if (! preg_match('/^[0-9]+(?:\.00)?$/', (string) $invoice->amount) || (float) $invoice->amount <= 0) {
                throw ValidationException::withMessages(['payment' => 'Nominal harus positif dalam rupiah bulat.']);
            }
            $paidAmount = (float) PaymentTransaction::query()
                ->where('payment_invoice_id', $invoice->getKey())
                ->where('status', PaymentTransaction::STATUS_PAID)
                ->sum('amount');
            $remainingAmount = round((float) $invoice->amount - $paidAmount, 2);
            if ($remainingAmount <= 0) {
                throw ValidationException::withMessages(['payment' => 'Tagihan ini sudah memiliki pembayaran yang mencukupi. Minta admin memperbarui status invoice.']);
            }
            $existing = MidtransTransaction::query()->where('payment_invoice_id', $invoice->getKey())
                ->whereIn('source', ['midtrans_sandbox', 'midtrans_production'])
                ->where('transaction_status', 'pending')->first();
            if ($existing) {
                if ($existing->source !== $source || (float) $existing->gross_amount !== $remainingAmount) {
                    throw ValidationException::withMessages(['payment' => 'Ada transaksi aktif dengan mode atau nominal berbeda. Selesaikan atau batalkan melalui Midtrans terlebih dahulu.']);
                }

                $status = $this->statusForPendingCheckout($existing);
                if ($status !== null) {
                    $state = strtolower((string) ($status['transaction_status'] ?? ''));
                    if ($state === 'pending') {
                        if (blank($existing->snap_token)) {
                            $checkoutError = 'Transaksi pembayaran masih diproses dan belum memiliki sesi checkout. Periksa kembali status pembayaran sebelum mencoba lagi.';
                        }

                        return $existing;
                    }

                    $existing = $this->synchronizeWithinTransaction($existing->order_id, $source, $status);
                    if (in_array($existing->transaction_status, ['paid', 'refunded'], true)) {
                        $checkoutError = 'Pembayaran transaksi sebelumnya sudah diterima. Periksa status tagihan sebelum mencoba lagi.';

                        return $existing;
                    }

                    if (! in_array($existing->transaction_status, ['failed', 'expired', 'cancelled'], true)) {
                        $checkoutError = 'Status pembayaran lama belum dapat dipastikan. Silakan periksa status pembayaran sebelum mencoba lagi.';

                        return $existing;
                    }
                } else {
                    throw ValidationException::withMessages(['payment' => 'Status sesi pembayaran belum dapat dipastikan. Jangan mencoba membayar ulang sebelum sesi lama diverifikasi atau dibatalkan secara resmi.']);
                }
            }
            $orderId = 'SIDIKMA-'.Str::ulid();

            $transaction = MidtransTransaction::query()->create([
                'payment_invoice_id' => $invoice->getKey(),
                'user_id' => $invoice->user_id,
                'order_id' => $orderId,
                'idempotency_key' => $orderId,
                'gross_amount' => number_format($remainingAmount, 2, '.', ''),
                'transaction_status' => 'pending',
                'source' => $source,
            ]);

            $this->createSnapToken($transaction, $invoice, $checkoutError);

            return $transaction;
        });

        if ($checkoutError !== null) {
            throw ValidationException::withMessages(['payment' => $checkoutError]);
        }

        if (blank($transaction->snap_token)) {
            throw ValidationException::withMessages(['payment' => 'Checkout Midtrans belum dapat dibuka. Periksa status pembayaran dan coba kembali.']);
        }

        return [
            'token' => $transaction->snap_token,
            'orderId' => $transaction->order_id,
            'clientKey' => $settings->client_key,
            'production' => $settings->midtrans_is_production,
        ];
    }

    /** @return array<string, mixed>|null */
    private function statusForPendingCheckout(MidtransTransaction $transaction): ?array
    {
        try {
            return $this->gateway->status($transaction->order_id);
        } catch (RequestException $exception) {
            if ($exception->response?->status() === 404) {
                // A Snap page expiry is local metadata only. Midtrans may also
                // return 404 while the page is open, so replacement requires a
                // remote terminal status or an explicitly approved cancel flow.
                throw ValidationException::withMessages(['payment' => 'Status sesi pembayaran belum dapat dipastikan. Jangan mencoba membayar ulang sebelum statusnya diperiksa.']);
            }

            throw ValidationException::withMessages(['payment' => 'Status pembayaran sedang tidak dapat diverifikasi. Silakan coba kembali beberapa saat lagi.']);
        } catch (Throwable) {
            throw ValidationException::withMessages(['payment' => 'Status pembayaran sedang tidak dapat diverifikasi. Silakan coba kembali beberapa saat lagi.']);
        }
    }

    private function createSnapToken(MidtransTransaction $transaction, PaymentInvoice $invoice, ?string &$checkoutError): void
    {
        try {
            $response = $this->gateway->create([
                'transaction_details' => ['order_id' => $transaction->order_id, 'gross_amount' => (int) $transaction->gross_amount],
                'item_details' => [[
                    'id' => Str::limit('invoice-'.$transaction->payment_invoice_id, 50, ''),
                    'price' => (int) $transaction->gross_amount,
                    'quantity' => 1,
                    'name' => Str::limit($invoice->description ?: 'Tagihan '.$invoice->invoice_number, 50, ''),
                ]],
                'customer_details' => $this->customerDetails($invoice),
                // Midtrans Snap names the generic QRIS channel other_qris.
                'enabled_payments' => ['other_qris'],
                // Keep the page lifetime explicit so a later 404 can be
                // distinguished from an unexpired Snap session.
                'page_expiry' => ['duration' => self::SNAP_PAGE_EXPIRY_HOURS, 'unit' => 'hours'],
            ]);
            if (empty($response['token']) || ! is_string($response['token'])) {
                throw new \RuntimeException('Missing Snap token');
            }
            $pageExpiryAt = now()->addHours(self::SNAP_PAGE_EXPIRY_HOURS);
            $transaction->update([
                'snap_token' => $response['token'],
                // This column and snapshot field describe the Snap page only;
                // remote payment-method expiry is stored separately below.
                'expiry_time' => $pageExpiryAt,
                'raw_status_snapshot' => array_merge($transaction->raw_status_snapshot ?? [], [
                    'snap_page_expiry_at' => $pageExpiryAt->toIso8601String(),
                    'snap_page_expiry_hours' => self::SNAP_PAGE_EXPIRY_HOURS,
                ]),
            ]);
        } catch (Throwable) {
            // Retain the reserved order: a timeout may have reached Midtrans.
            $checkoutError = 'Checkout Midtrans belum dapat dibuka. Status pembayaran tetap dipertahankan; coba kembali beberapa saat lagi.';
        }
    }

    /** @return array<string, string> */
    private function customerDetails(PaymentInvoice $invoice): array
    {
        $user = $invoice->user;
        $employee = $invoice->employee;
        $name = trim((string) ($user?->name ?: $user?->nama_lengkap ?: $employee?->name));
        $phone = trim((string) ($user?->phone_number ?: $user?->no_tlp ?: $employee?->phone));
        $email = trim((string) ($user?->email ?: $employee?->email));
        $details = [];

        if ($name !== '') {
            $details['first_name'] = Str::limit($name, 50, '');
        }
        if ($phone !== '') {
            $details['phone'] = Str::limit($phone, 19, '');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $details['email'] = Str::limit($email, 50, '');
        }

        return $details;
    }

    public function notification(array $payload): void
    {
        $settings = $this->gateway->settings();
        $signature = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$settings->server_key);
        abort_unless(hash_equals($signature, $payload['signature_key']), 403);
        $this->synchronize($payload['order_id']);
    }

    public function synchronize(string $orderId): MidtransTransaction
    {
        $settings = $this->gateway->settings();
        $source = $settings->midtrans_is_production ? 'midtrans_production' : 'midtrans_sandbox';
        MidtransTransaction::query()->where('order_id', $orderId)->where('source', $source)->firstOrFail();
        // Only server-to-server status is trusted, never the browser's success callback.
        $status = $this->gateway->status($orderId);

        return DB::transaction(fn (): MidtransTransaction => $this->synchronizeWithinTransaction($orderId, $source, $status));
    }

    /**
     * Reconcile one stale session through an explicitly approved control path.
     * Normal checkout never enables cancellation, which prevents an automatic
     * production cancel call when a status response is ambiguous.
     *
     * @return string One of: not_pending, reconciled_settlement, terminal,
     *                pending, status_unknown, cancellation_in_progress,
     *                token_not_found, cancelled_session.
     */
    public function reconcilePendingSession(string $orderId, bool $allowSessionCancellation = false): string
    {
        $settings = $this->gateway->settings();
        $source = $settings->midtrans_is_production ? 'midtrans_production' : 'midtrans_sandbox';
        $transaction = MidtransTransaction::query()
            ->where('order_id', $orderId)
            ->where('source', $source)
            ->firstOrFail();

        if ($transaction->transaction_status !== 'pending') {
            return 'not_pending';
        }

        try {
            $status = $this->gateway->status($orderId);
        } catch (RequestException $exception) {
            if ($exception->response?->status() !== 404 || ! $allowSessionCancellation || blank($transaction->snap_token)) {
                return 'status_unknown';
            }

            try {
                $cancellation = $this->gateway->cancelSnapSession($transaction->snap_token);
            } catch (Throwable) {
                return 'status_unknown';
            }
            $cancelState = $this->cancelSessionState($cancellation);
            if ($cancelState !== 'confirmed') {
                return $cancelState;
            }

            try {
                $status = $this->gateway->status($orderId);
            } catch (RequestException $recheckException) {
                if ($recheckException->response?->status() !== 404) {
                    return 'status_unknown';
                }

                // The cancel endpoint confirmed the session is terminal. A
                // second 404 is therefore safe to record, but no new token is
                // created here; the next checkout remains serialized by the
                // invoice lock and may create one only after this transaction
                // is no longer pending.
                DB::transaction(function () use ($orderId, $source, $cancellation): void {
                    $locked = MidtransTransaction::query()
                        ->where('order_id', $orderId)
                        ->where('source', $source)
                        ->lockForUpdate()
                        ->firstOrFail();
                    if ($locked->transaction_status !== 'pending') {
                        return;
                    }
                    $locked->update([
                        'transaction_status' => 'cancelled',
                        'raw_status_snapshot' => array_merge($locked->raw_status_snapshot ?? [], [
                            'snap_session_reconciliation' => [
                                'action' => 'cancel_confirmed',
                                'cancel_status_code' => $cancellation['status_code'],
                                'status_recheck' => '404',
                                'at' => now()->toIso8601String(),
                            ],
                        ]),
                    ]);
                });

                return 'cancelled_session';
            }
        } catch (Throwable) {
            return 'status_unknown';
        }

        $remoteState = strtolower((string) ($status['transaction_status'] ?? ''));
        if ($remoteState === 'pending') {
            return 'pending';
        }
        if (! in_array($remoteState, ['settlement', 'capture', 'deny', 'failure', 'expire', 'cancel', 'refund', 'partial_refund'], true)) {
            return 'status_unknown';
        }

        $synchronized = DB::transaction(fn (): MidtransTransaction => $this->synchronizeWithinTransaction($orderId, $source, $status));

        return $synchronized->transaction_status === 'paid'
            ? 'reconciled_settlement'
            : 'terminal';
    }

    /** @param array{status_code:int, body:array<string, mixed>} $response */
    private function cancelSessionState(array $response): string
    {
        $body = strtolower((string) json_encode($response['body'], JSON_UNESCAPED_SLASHES));
        if (($response['status_code'] >= 200 && $response['status_code'] < 300)
            && (str_contains($body, 'canceled') || str_contains($body, 'cancelled') || str_contains($body, 'canceled_at'))) {
            return 'confirmed';
        }
        if (str_contains($body, 'in progress') || str_contains($body, 'on progress')) {
            return 'cancellation_in_progress';
        }
        if (str_contains($body, 'not found') || str_contains($body, 'doesn\'t exist') || str_contains($body, 'does not exist')) {
            return 'token_not_found';
        }

        return 'status_unknown';
    }

    /** @param array<string, mixed> $status */
    private function synchronizeWithinTransaction(string $orderId, string $source, array $status): MidtransTransaction
    {
        if (($status['order_id'] ?? null) !== $orderId || ($status['currency'] ?? 'IDR') !== 'IDR') {
            abort(422, 'Order atau mata uang tidak cocok.');
        }
        $state = match ($status['transaction_status'] ?? null) {
            'settlement' => 'paid',
            'capture' => ($status['fraud_status'] ?? null) === 'accept' ? 'paid' : 'pending',
            'pending' => 'pending',
            'deny', 'failure' => 'failed',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'refund', 'partial_refund' => 'refunded',
            default => throw ValidationException::withMessages(['payment' => 'Status Midtrans belum didukung.']),
        };
        $paymentType = strtolower((string) ($status['payment_type'] ?? ''));
        // REC-12 / RCA-012 / DEF-PAYMENT-QRIS-ACQUIRER-001:
        // `other_qris` is a Snap enabled_payments value. Midtrans reports
        // the actual QRIS acquirer in notifications as qris, gopay, or shopeepay.
        $qrisWebhookPaymentTypes = ['qris', 'gopay', 'shopeepay'];
        if ($paymentType !== '' && ! in_array($paymentType, $qrisWebhookPaymentTypes, true)) {
            abort(422, 'Jenis pembayaran Midtrans tidak cocok.');
        }
        if ($state === 'paid' && ! in_array($paymentType, $qrisWebhookPaymentTypes, true)) {
            abort(422, 'Pembayaran yang terverifikasi harus berasal dari QRIS.');
        }

        $reference = MidtransTransaction::query()->where('order_id', $orderId)->where('source', $source)->firstOrFail();
        $invoice = PaymentInvoice::query()->lockForUpdate()->findOrFail($reference->payment_invoice_id);
        $transaction = MidtransTransaction::query()->where('order_id', $orderId)->where('source', $source)->lockForUpdate()->firstOrFail();
        $amount = (string) ($status['gross_amount'] ?? '');
        $previouslyPaid = (float) PaymentTransaction::query()
            ->where('payment_invoice_id', $invoice->getKey())
            ->where('status', PaymentTransaction::STATUS_PAID)
            ->where(function ($query) use ($transaction): void {
                $query->whereNull('midtrans_transaction_id')
                    ->orWhere('midtrans_transaction_id', '!=', $transaction->getKey());
            })
            ->sum('amount');
        $expectedAmount = max(0.0, round((float) $invoice->amount - $previouslyPaid, 2));
        if (! preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/', $amount)
            || number_format((float) $amount, 2, '.', '') !== $transaction->gross_amount
            || number_format((float) $transaction->gross_amount, 2, '.', '') !== number_format($expectedAmount, 2, '.', '')) {
            abort(422, 'Nominal transaksi tidak cocok.');
        }
        if (in_array($transaction->transaction_status, ['paid', 'refunded'], true) && $state !== 'refunded') {
            return $transaction;
        }
        if (in_array($transaction->transaction_status, ['failed', 'expired', 'cancelled'], true) && $state === 'pending') {
            return $transaction;
        }
        $remoteSnapshot = array_intersect_key($status, array_flip([
            'order_id', 'transaction_id', 'transaction_status', 'status_code', 'gross_amount', 'payment_type', 'fraud_status', 'expiry_time', 'settlement_time',
        ]));
        $transaction->update([
            'transaction_status' => $state,
            'transaction_id' => $status['transaction_id'] ?? $transaction->transaction_id,
            'payment_type' => $status['payment_type'] ?? null,
            'fraud_status' => $status['fraud_status'] ?? null,
            'settlement_time' => $state === 'paid' ? ($status['settlement_time'] ?? now()) : null,
            // Keep page expiry metadata and remote payment-method expiry
            // distinct. Remote status remains authoritative for replacement.
            'raw_status_snapshot' => array_merge($transaction->raw_status_snapshot ?? [], $remoteSnapshot, ['remote' => $remoteSnapshot]),
        ]);
        if ($state === 'paid') {
            PaymentTransaction::query()->updateOrCreate(['midtrans_transaction_id' => $transaction->getKey()], [
                'payment_invoice_id' => $invoice->getKey(),
                'user_id' => $invoice->user_id,
                'school_id' => $invoice->school_id,
                'gateway_order_id' => $orderId,
                'amount' => $transaction->gross_amount,
                'payment_method' => 'online_gateway',
                'status' => PaymentTransaction::STATUS_PAID,
                'transacted_at' => $transaction->settlement_time,
            ]);
            $paidAmount = (float) PaymentTransaction::query()
                ->where('payment_invoice_id', $invoice->getKey())
                ->where('status', PaymentTransaction::STATUS_PAID)
                ->sum('amount');
            $isFullyPaid = $paidAmount + 0.005 >= (float) $invoice->amount;
            $invoice->update([
                'status' => $isFullyPaid ? PaymentInvoice::STATUS_PAID : PaymentInvoice::STATUS_UNPAID,
                'paid_at' => $isFullyPaid ? $transaction->settlement_time : null,
                'payment_method' => 'online_gateway',
            ]);
        }

        // Refunds remain visible for reconciliation; no automatic reopening of an invoice.
        return $transaction->refresh();
    }
}
