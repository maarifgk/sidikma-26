@php
    $paidAmount = (float) $invoice->transactions()
        ->where('status', \App\Models\PaymentTransaction::STATUS_PAID)
        ->sum('amount');
    $remainingAmount = max(0, (float) $invoice->amount - $paidAmount);
@endphp
<div>
    <dl style="display: grid; gap: 0.75rem;">
        <div><dt>Nomor Invoice</dt><dd>{{ $invoice->invoice_number }}</dd></div>
        <div><dt>Jenis Pembayaran</dt><dd>{{ $invoice->description }}</dd></div>
        <div><dt>Sekolah</dt><dd>{{ $invoice->school?->name ?? '-' }}</dd></div>
        <div><dt>Tahun Ajaran</dt><dd>{{ $invoice->academic_year }}</dd></div>
        <div><dt>Total Tagihan</dt><dd><strong>Rp {{ number_format($invoice->amount, 0, ',', '.') }}</strong></dd></div>
        <div><dt>Sudah Dibayar</dt><dd>Rp {{ number_format($paidAmount, 0, ',', '.') }}</dd></div>
        <div><dt>Sisa Tagihan</dt><dd><strong>Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong></dd></div>
    </dl>
    <p>Pembayaran diproses melalui Midtrans Snap. Metode yang tersedia, termasuk QRIS bila diaktifkan oleh merchant, akan ditampilkan oleh checkout Midtrans.</p>
    @error('payment') <p role="alert" style="color: #dc2626;">{{ $message }}</p> @enderror
</div>
