<div style="display: grid; gap: 1rem;">
    <section class="fi-section" style="padding: 1rem 1.25rem; overflow-x: auto;">
        <div style="margin-bottom: 0.85rem;">
            <h2 style="font-size: 1.15rem; font-weight: 700;">Informasi Pembayaran Aplikasi SIDIKMA</h2>
            <p style="opacity: 0.7;">Informasi tarif dan ketentuan yang ditetapkan oleh Admin Induk.</p>
        </div>
        @foreach ($feeSections as $section)
            <div style="margin-top: 1rem; min-width: 28rem;">
                <div style="display: flex; justify-content: space-between; gap: 1rem; padding: 0.65rem 0; border-bottom: 2px solid #d1d5db; font-weight: 700;">
                    <span>{{ $section['heading'] }}</span>
                    <span>Nominal</span>
                </div>
                @forelse ($section['items'] as $item)
                    <div style="display: flex; justify-content: space-between; gap: 1rem; padding: 0.65rem 0; border-bottom: 1px solid #e5e7eb;">
                        <span>{{ $item['label'] }}</span>
                        <strong style="white-space: nowrap;">Rp {{ number_format($item['amount'], 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <div style="padding: 0.75rem 0; opacity: 0.7;">Belum ada informasi pada kelompok ini.</div>
                @endforelse
            </div>
        @endforeach
    </section>

    <section class="fi-section" style="padding: 1rem 1.25rem; overflow-x: auto;">
        <div style="display: flex; justify-content: space-between; align-items: end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
            <div>
                <h2 style="font-size: 1.15rem; font-weight: 700;">Rincian Pembayaran IURAN</h2>
                <p style="opacity: 0.7;">Rincian ini mengikuti invoice IURAN yang tersedia untuk sekolah Anda.</p>
            </div>
            @if (count($iuranPeriods) > 0)
                <label style="min-width: min(100%, 22rem);">
                    <span style="display: block; margin-bottom: 0.35rem; font-size: 0.8rem; opacity: 0.7;">Periode pembayaran</span>
                    <select wire:model.live="selectedIuranPeriod" style="width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.75rem; background: white;">
                        @foreach ($iuranPeriods as $periodKey => $period)
                            <option value="{{ $periodKey }}">{{ $period['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>

        @if ($selectedIuranSummary)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
                @foreach ([
                    ['label' => 'Sekolah/Madrasah', 'value' => $selectedIuranSummary['schoolName']],
                    ['label' => 'Periode', 'value' => $selectedIuranSummary['label']],
                    ['label' => 'Nominal Tagihan', 'value' => 'Rp '.number_format($selectedIuranSummary['totalAmount'], 0, ',', '.')],
                    ['label' => 'Sudah Lunas', 'value' => 'Rp '.number_format($selectedIuranSummary['paidAmount'], 0, ',', '.')],
                    ['label' => 'Sisa Belum Lunas', 'value' => 'Rp '.number_format($selectedIuranSummary['unpaidAmount'], 0, ',', '.')],
                    ['label' => 'Status Pembayaran', 'value' => $selectedIuranSummary['status']],
                ] as $item)
                    <div style="padding: 0.8rem; border: 1px solid #e5e7eb; border-radius: 0.6rem;">
                        <span style="display: block; font-size: 0.75rem; opacity: 0.7;">{{ $item['label'] }}</span>
                        <strong>{{ $item['value'] }}</strong>
                    </div>
                @endforeach
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; min-width: 48rem; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 2px solid #d1d5db; text-align: left;">
                            <th style="padding: 0.65rem;">Nomor Invoice</th>
                            <th style="padding: 0.65rem;">Komponen IURAN</th>
                            <th style="padding: 0.65rem; text-align: right;">Nominal</th>
                            <th style="padding: 0.65rem; text-align: right;">Dibayarkan</th>
                            <th style="padding: 0.65rem; text-align: right;">Sisa</th>
                            <th style="padding: 0.65rem;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($selectedIuranSummary['invoices'] as $invoice)
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.65rem;">{{ $invoice['invoiceNumber'] }}</td>
                                <td style="padding: 0.65rem;">{{ $invoice['description'] }}</td>
                                <td style="padding: 0.65rem; text-align: right;">Rp {{ number_format($invoice['amount'], 0, ',', '.') }}</td>
                                <td style="padding: 0.65rem; text-align: right;">Rp {{ number_format($invoice['paidAmount'], 0, ',', '.') }}</td>
                                <td style="padding: 0.65rem; text-align: right;">Rp {{ number_format($invoice['remainingAmount'], 0, ',', '.') }}</td>
                                <td style="padding: 0.65rem; color: {{ $invoice['status'] === \App\Models\PaymentInvoice::STATUS_PAID ? '#059669' : '#dc2626' }}; font-weight: 700;">
                                    {{ $invoice['status'] === \App\Models\PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="padding: 0.85rem; border: 1px dashed #d1d5db; border-radius: 0.6rem; opacity: 0.7;">Belum ada invoice IURAN untuk sekolah ini.</div>
        @endif
    </section>

    <div class="fi-section" style="padding: 1rem 1.25rem;">
        <span style="display: block; font-size: 0.8rem; opacity: 0.7;">Sekolah/Madrasah</span>
        <strong style="font-size: 1.25rem;">{{ $schoolName }}</strong>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
        @foreach ([
            ['label' => 'Total Tagihan', 'value' => $totalAmount, 'icon' => 'heroicon-o-banknotes'],
            ['label' => 'Sudah Lunas', 'value' => $paidAmount, 'icon' => 'heroicon-o-check-circle'],
            ['label' => 'Belum Lunas', 'value' => $unpaidAmount, 'icon' => 'heroicon-o-clock'],
        ] as $card)
            <div class="fi-section" style="padding: 1rem 1.25rem; display: flex; align-items: center; gap: 1rem;">
                <x-filament::icon :icon="$card['icon']" style="width: 2rem; height: 2rem;" />
                <div>
                    <span style="display: block; font-size: 0.8rem; opacity: 0.7;">{{ $card['label'] }}</span>
                    <strong style="display: block; font-size: 1.25rem;">Rp {{ number_format($card['value'], 0, ',', '.') }}</strong>
                </div>
            </div>
        @endforeach
    </div>

    <div style="text-align: center; opacity: 0.65; font-size: 0.8rem;">© SIDIKMA</div>
</div>
