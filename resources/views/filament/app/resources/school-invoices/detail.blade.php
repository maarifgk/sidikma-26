<div style="display: grid; gap: 1rem;">
    <div class="fi-section" style="padding: 1.25rem;">
        <h2 style="font-size: 1.35rem; font-weight: 700;">Detail Invoice</h2>
        <p style="opacity: 0.7;">{{ $invoice->school?->name ?? '-' }}</p>
    </div>

    <div class="fi-section" style="padding: 1.25rem; display: grid; gap: 0.75rem;">
        @foreach ([
            'Nomor Invoice' => $invoice->invoice_number,
            'Jenis Pembayaran' => $invoice->description,
            'Tahun' => $invoice->academic_year,
            'Periode' => $invoice->due_date?->format('d-m-Y') ?? '-',
            'Nominal Tagihan' => 'Rp '.number_format((float) $invoice->amount, 0, ',', '.'),
            'Tanggal Pembayaran' => $invoice->paid_at?->format('d-m-Y H:i') ?? '-',
        ] as $label => $value)
            <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.65rem;">
                <span style="opacity: 0.7;">{{ $label }}</span>
                <strong style="text-align: right;">{{ $value }}</strong>
            </div>
        @endforeach

        <div style="display: flex; justify-content: space-between; gap: 1rem; padding-top: 0.25rem;">
            <span style="opacity: 0.7;">Status Pembayaran</span>
            <strong style="color: {{ $invoice->status === \App\Models\PaymentInvoice::STATUS_PAID ? '#059669' : '#dc2626' }};">
                {{ $invoice->status === \App\Models\PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas' }}
            </strong>
        </div>
    </div>

    <div style="text-align: center; opacity: 0.65; font-size: 0.8rem;">© SIDIKMA</div>
</div>
