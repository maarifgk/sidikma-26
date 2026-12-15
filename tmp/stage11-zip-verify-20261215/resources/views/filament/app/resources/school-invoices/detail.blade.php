<style>
    .sidikma-invoice-detail {
        color: #102a43;
        display: grid;
        gap: 1rem;
        font-family: Cambria, "Times New Roman", serif;
    }
    .sidikma-invoice-detail .fi-section {
        border: 1px solid #d9e3e8;
        border-radius: 0.9rem;
        box-shadow: 0 8px 22px rgba(16, 42, 67, 0.05);
    }
    .sidikma-invoice-detail h2 {
        color: #102a43;
        font-weight: 700;
        letter-spacing: -0.01em;
    }
    .sidikma-invoice-detail table th {
        color: #36566c;
        font-size: 0.76rem;
        font-weight: 600;
    }
    .sidikma-invoice-detail table td {
        font-size: 0.86rem;
        font-weight: 450;
    }
    .sidikma-invoice-detail .sidikma-invoice-action {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        border-radius: 0.55rem;
        font-weight: 600;
        padding: 0.65rem 0.9rem;
        text-decoration: none;
    }
    .sidikma-invoice-detail .sidikma-invoice-action--back {
        background: #f1f5f9;
        color: #36566c;
    }
    .sidikma-invoice-detail .sidikma-invoice-action--download {
        background: #059669;
        color: #fff;
    }
    .sidikma-invoice-detail .sidikma-invoice-action:focus-visible {
        outline: 3px solid rgba(37, 99, 235, 0.25);
        outline-offset: 2px;
    }
    @media (max-width: 640px) {
        .sidikma-invoice-detail .fi-section { border-radius: 0.7rem; padding: 0.9rem !important; }
        .sidikma-invoice-detail table { min-width: 42rem !important; }
    }
</style>

<div class="sidikma-invoice-detail">
    <div class="fi-section" style="padding: 1.25rem;">
<a class="sidikma-invoice-action sidikma-invoice-action--back" href="{{ $backUrl }}" style="margin-bottom: 1rem;">&larr; Kembali</a>
        <h2 style="font-size: 1.35rem; font-weight: 700;">Detail Rincian Tagihan</h2>
        <p style="opacity: 0.7;">{{ $invoice->school?->name ?? '-' }}</p>
    </div>

    <div class="fi-section" style="padding: 1.25rem; display: grid; gap: 0.75rem;">
        @foreach ([
            'Nomor Invoice' => $invoice->invoice_number,
            'Jenis Pembayaran' => $invoice->description,
            'Tahun' => $invoice->academic_year,
            'Periode' => $iuranDetail['semesterLabel'] ?? ($invoice->due_date?->format('d-m-Y') ?? '-'),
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
            <strong style="color: {{ ($iuranDetail['statusLabel'] ?? ($invoice->status === \App\Models\PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas')) === 'Lunas' ? '#059669' : '#dc2626' }};">
                {{ $iuranDetail['statusLabel'] ?? ($invoice->status === \App\Models\PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas') }}
            </strong>
        </div>
    </div>

    @if ($iuranDetail)
        <section class="fi-section" style="padding: 1.25rem; overflow-x: auto;">
            <h2 style="font-size: 1.15rem; font-weight: 700;">Rincian Pembayaran IURAN</h2>
            <p style="opacity: 0.7;">{{ $iuranDetail['periodLabel'] }}</p>
            @if ($iuranDetail['semesterLabel'])
                <p style="margin-top: 0.25rem; opacity: 0.7;">{{ $iuranDetail['semesterLabel'] }}</p>
            @endif
            <p style="margin-top: 0.75rem; opacity: 0.7;">{{ $iuranDetail['componentNote'] }}</p>
            <p style="margin-top: 0.35rem; opacity: 0.7;">{{ $iuranDetail['calculationNote'] }}</p>

            @if (!empty($iuranDetail['components']))
            <table style="width: 100%; min-width: 46rem; margin-top: 1rem; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid #d1d5db; text-align: left;">
                        <th style="padding: 0.65rem;">Komponen IURAN</th>
                        <th style="padding: 0.65rem;">Jumlah</th>
                        <th style="padding: 0.65rem; text-align: right;">Tarif</th>
                        <th style="padding: 0.65rem; text-align: right;">Total Tagihan Komponen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($iuranDetail['components'] as $component)
                        <tr style="border-bottom: 1px solid #e5e7eb;">
                            <td style="padding: 0.65rem;">{{ $component['component'] }}</td>
                            <td style="padding: 0.65rem;">{{ $component['population'] ?? '—' }}</td>
                            <td style="padding: 0.65rem; text-align: right;">{{ $component['rate'] === null ? '—' : 'Rp '.number_format($component['rate'], 0, ',', '.') }}</td>
                            <td style="padding: 0.65rem; text-align: right;">{{ $component['subtotal'] === null ? '—' : 'Rp '.number_format((float) $component['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr style="border-top: 2px solid #9ca3af; font-weight: 700;">
                        <td style="padding: 0.65rem;">TOTAL KESELURUHAN</td>
                        <td style="padding: 0.65rem;"></td>
                        <td style="padding: 0.65rem;"></td>
                        <td style="padding: 0.65rem; text-align: right;">Rp {{ number_format($iuranDetail['totalCalculation'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
            @else
                <p style="margin-top: 1rem; color: #b42323; font-weight: 600;">{{ $iuranDetail['componentNote'] }}</p>
            @endif

            <div style="display: grid; gap: 0.65rem; margin-top: 1rem;">
                @foreach ([
                    'Total Komponen Tersedia' => 'Rp '.number_format($iuranDetail['totalCalculation'], 0, ',', '.'),
                    'Nominal Invoice Resmi' => 'Rp '.number_format($iuranDetail['invoiceAmount'], 0, ',', '.'),
                    'Jumlah Dibayarkan' => 'Rp '.number_format($iuranDetail['paidAmount'], 0, ',', '.'),
                    'Sisa Pembayaran' => 'Rp '.number_format($iuranDetail['remainingAmount'], 0, ',', '.'),
                    'Status Pembayaran' => $iuranDetail['statusLabel'],
                ] as $label => $value)
                    <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.65rem;">
                        <span style="opacity: 0.7;">{{ $label }}</span>
                        <strong>{{ $value }}</strong>
                    </div>
                @endforeach
            </div>
            @if (abs($iuranDetail['calculationDifference']) > 0.009)
                <p style="margin-top: 0.75rem; color: #b45309;">
                    Selisih simulasi dengan nominal invoice: Rp {{ number_format(abs($iuranDetail['calculationDifference']), 0, ',', '.') }}.
                    Nominal invoice tetap mengikuti data PaymentInvoice.
                </p>
            @endif
        </section>
    @endif

    @if ($paymentProofUrl)
        <div class="fi-section" style="padding: 1.25rem;">
<a class="sidikma-invoice-action sidikma-invoice-action--download" href="{{ $paymentProofUrl }}" target="_blank" rel="noopener">&darr; Download Bukti Pembayaran</a>
        </div>
    @elseif ($invoice->status === \App\Models\PaymentInvoice::STATUS_PAID)
        <div class="fi-section" style="padding: 1.25rem; opacity: 0.7;">Bukti pembayaran belum tersedia.</div>
    @endif

    <div style="text-align: center; opacity: 0.65; font-size: 0.8rem;">© SIDIKMA</div>
</div>
