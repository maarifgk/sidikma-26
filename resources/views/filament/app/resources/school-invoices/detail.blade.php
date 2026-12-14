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

    @if ($iuranDetail)
        <section class="fi-section" style="padding: 1.25rem; overflow-x: auto;">
            <h2 style="font-size: 1.15rem; font-weight: 700;">Rincian Pembayaran IURAN</h2>
            <p style="opacity: 0.7;">{{ $iuranDetail['periodLabel'] }}</p>

            <table style="width: 100%; min-width: 46rem; margin-top: 1rem; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid #d1d5db; text-align: left;">
                        <th style="padding: 0.65rem;">Komponen IURAN</th>
                        <th style="padding: 0.65rem;">Jumlah</th>
                        <th style="padding: 0.65rem; text-align: right;">Tarif</th>
                        <th style="padding: 0.65rem; text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($iuranDetail['components'] as $component)
                        <tr style="border-bottom: 1px solid #e5e7eb;">
                            <td style="padding: 0.65rem;">{{ $component['component'] }}</td>
                            <td style="padding: 0.65rem;">{{ $component['population'] ?? '—' }}</td>
                            <td style="padding: 0.65rem; text-align: right;">{{ $component['rate'] === null ? '—' : 'Rp '.number_format($component['rate'], 0, ',', '.') }}</td>
                            <td style="padding: 0.65rem; text-align: right;">Rp {{ number_format($component['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="display: grid; gap: 0.65rem; margin-top: 1rem;">
                @foreach ([
                    'Total Perhitungan IURAN' => 'Rp '.number_format($iuranDetail['totalCalculation'], 0, ',', '.'),
                    'Nominal Invoice' => 'Rp '.number_format($iuranDetail['invoiceAmount'], 0, ',', '.'),
                    'Jumlah Dibayarkan' => 'Rp '.number_format($iuranDetail['paidAmount'], 0, ',', '.'),
                    'Sisa Pembayaran' => 'Rp '.number_format($iuranDetail['remainingAmount'], 0, ',', '.'),
                ] as $label => $value)
                    <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.65rem;">
                        <span style="opacity: 0.7;">{{ $label }}</span>
                        <strong>{{ $value }}</strong>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div style="text-align: center; opacity: 0.65; font-size: 0.8rem;">© SIDIKMA</div>
</div>
