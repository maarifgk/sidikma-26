<style>
    .sidikma-invoice-page {
        --invoice-ink: #102a43;
        --invoice-muted: #587083;
        --invoice-line: #d9e3e8;
        --invoice-blue: #2563eb;
        --invoice-green: #059669;
        --invoice-red: #dc2626;
        color: var(--invoice-ink);
        display: grid;
        gap: 1.15rem;
        font-family: Inter, ui-sans-serif, system-ui, sans-serif;
    }
    .sidikma-invoice-page .fi-section,
    .sidikma-invoice-page .fi-ta-ctn {
        border: 1px solid var(--invoice-line);
        border-radius: 0.9rem;
        box-shadow: 0 8px 22px rgba(16, 42, 67, 0.05);
    }
    .sidikma-invoice-page h2 {
        color: var(--invoice-ink);
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -0.01em;
    }
    .sidikma-invoice-page p,
    .sidikma-invoice-page span {
        color: var(--invoice-muted);
    }
    .sidikma-invoice-page table th {
        color: #36566c;
        font-size: 0.76rem;
        font-weight: 600;
    }
    .sidikma-invoice-page table td {
        font-size: 0.86rem;
        font-weight: 450;
    }
    .sidikma-invoice-stat {
        position: relative;
        overflow: hidden;
        border-top: 3px solid transparent !important;
    }
    .sidikma-invoice-stat strong {
        color: var(--invoice-ink);
        font-size: 1.2rem;
        font-weight: 700;
    }
    .sidikma-invoice-stat--total { border-top-color: var(--invoice-blue) !important; background: #f5f8ff; }
    .sidikma-invoice-stat--total svg { color: var(--invoice-blue); }
    .sidikma-invoice-stat--paid { border-top-color: var(--invoice-green) !important; background: #f3fbf7; }
    .sidikma-invoice-stat--paid svg { color: var(--invoice-green); }
    .sidikma-invoice-stat--unpaid { border-top-color: var(--invoice-red) !important; background: #fff6f6; }
    .sidikma-invoice-stat--unpaid svg { color: var(--invoice-red); }
    .sidikma-invoice-period {
        border: 1px solid #cfe0e8;
        border-radius: 0.65rem;
        color: var(--invoice-ink);
        font-weight: 600;
    }
    .sidikma-invoice-page a:focus-visible,
    .sidikma-invoice-page select:focus-visible {
        outline: 3px solid rgba(37, 99, 235, 0.25);
        outline-offset: 2px;
    }
    @media (max-width: 640px) {
        .sidikma-invoice-page { gap: 0.85rem; }
        .sidikma-invoice-page .fi-section { border-radius: 0.7rem; padding: 0.9rem !important; }
        .sidikma-invoice-page table { min-width: 42rem !important; }
        .sidikma-invoice-stat strong { font-size: 1.05rem; }
    }
</style>

<div class="sidikma-invoice-page sidikma-invoice-redesign">
    <style>
        .sidikma-invoice-redesign {
            --invoice-green: #075C40;
            --invoice-header: #DDEEE3;
            --invoice-blue: #194F9C;
            --invoice-paid: #087445;
            --invoice-unpaid: #B92323;
            --invoice-bg: #F4F8F6;
            background: var(--invoice-bg);
            color: #17211d;
            font-family: Cambria, "Times New Roman", serif;
        }
        .sidikma-invoice-redesign > :not(.sidikma-invoice-final-content) { display: none !important; }
        .sidikma-invoice-final-content { display: grid; gap: 1.25rem; }
        .sidikma-invoice-final-content h1,
        .sidikma-invoice-final-content h2,
        .sidikma-invoice-final-content h3 { margin: 0; color: var(--invoice-green); font-weight: 700; }
        .sidikma-invoice-final-content h1 { font-size: clamp(1.5rem, 2.5vw, 2rem); }
        .sidikma-invoice-final-content h2 { font-size: 1.15rem; }
        .sidikma-invoice-final-content h3 { font-size: 1rem; }
        .sidikma-invoice-school-name { margin-top: .25rem; color: #46534c; font-size: 1rem; }
        .sidikma-invoice-summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
        .sidikma-invoice-summary-card,
        .sidikma-invoice-panel { background: #fff; border: 1px solid #d9e6df; border-radius: 1rem; box-shadow: 0 5px 16px rgba(7,92,64,.06); }
        .sidikma-invoice-summary-card { padding: 1rem; border-top: 4px solid var(--invoice-green); }
        .sidikma-invoice-summary-card.total { border-top-color: var(--invoice-blue); }
        .sidikma-invoice-summary-card.paid { border-top-color: var(--invoice-paid); }
        .sidikma-invoice-summary-card.unpaid { border-top-color: var(--invoice-unpaid); }
        .sidikma-invoice-summary-card .label { color: #56635c; font-size: .82rem; font-weight: 600; }
        .sidikma-invoice-summary-card .value { margin-top: .35rem; font-size: 1.35rem; font-weight: 700; }
        .sidikma-invoice-summary-card.total .value { color: var(--invoice-blue); }
        .sidikma-invoice-summary-card.paid .value { color: var(--invoice-paid); }
        .sidikma-invoice-summary-card.unpaid .value { color: var(--invoice-unpaid); }
        .sidikma-invoice-panel { padding: 1.1rem; }
        .sidikma-invoice-table-wrap { overflow-x: auto; }
        .sidikma-invoice-final-content table { width: 100%; border-collapse: collapse; }
        .sidikma-invoice-final-content th { background: var(--invoice-header); color: var(--invoice-green); font-weight: 600; text-align: left; }
        .sidikma-invoice-final-content th,
        .sidikma-invoice-final-content td { padding: .65rem .7rem; border-bottom: 1px solid #e3ece7; vertical-align: top; }
        .sidikma-invoice-final-content .period-picker { max-width: 20rem; margin-top: .75rem; }
        .sidikma-invoice-semester { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #d9e6df; }
        .sidikma-invoice-semester:first-of-type { border-top: 0; padding-top: 0; }
        .sidikma-invoice-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .6rem; margin: .75rem 0; }
        .sidikma-invoice-meta div { background: #f8fbf9; border-radius: .65rem; padding: .65rem; }
        .sidikma-invoice-meta small { display: block; color: #56635c; font-size: .75rem; }
        .sidikma-invoice-meta strong { display: block; margin-top: .2rem; }
        .sidikma-invoice-status { font-weight: 700; }
        .sidikma-invoice-status.paid { color: var(--invoice-paid); }
        .sidikma-invoice-status.unpaid { color: var(--invoice-unpaid); }
        .sidikma-invoice-actions { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .75rem; }
        .sidikma-invoice-action { display: inline-flex; align-items: center; border-radius: .55rem; padding: .45rem .7rem; font-size: .8rem; font-weight: 600; text-decoration: none; }
        .sidikma-invoice-action.view { background: #e7f2ed; color: var(--invoice-green); }
        .sidikma-invoice-action.download { background: #e8eef9; color: var(--invoice-blue); }
        .sidikma-invoice-muted { color: #66746d; font-size: .88rem; }
        .sidikma-invoice-note { margin: .75rem 0 0; color: #66746d; font-size: .84rem; }
        @media (max-width: 760px) {
            .sidikma-invoice-summary-grid, .sidikma-invoice-meta { grid-template-columns: 1fr; }
            .sidikma-invoice-panel { padding: .85rem; }
        }
    </style>

    <div class="sidikma-invoice-final-content">
        <header>
            <h1>Detail Rincian Tagihan</h1>
            <p class="sidikma-invoice-school-name">{{ $schoolName ?: 'Sekolah/Madrasah' }}</p>
        </header>

        <section class="sidikma-invoice-summary-grid" aria-label="Ringkasan tagihan">
            <div class="sidikma-invoice-summary-card total"><div class="label">Total Tagihan</div><div class="value">Rp {{ number_format((float) ($totalAmount ?? 0), 0, ',', '.') }}</div></div>
            <div class="sidikma-invoice-summary-card paid"><div class="label">Sudah Lunas</div><div class="value">Rp {{ number_format((float) ($paidAmount ?? 0), 0, ',', '.') }}</div></div>
            <div class="sidikma-invoice-summary-card unpaid"><div class="label">Belum Lunas</div><div class="value">Rp {{ number_format((float) ($unpaidAmount ?? 0), 0, ',', '.') }}</div></div>
        </section>

        <section class="sidikma-invoice-panel">
            <h2>Informasi Pembayaran Aplikasi SIDIKMA</h2>
            <div class="sidikma-invoice-table-wrap" style="margin-top:.75rem">
                <table>
                    <thead><tr><th>No</th><th>Jenis IURAN</th><th>Tarif</th></tr></thead>
                    <tbody>
                    @forelse (collect($feeSections ?? [])->filter(fn ($section) => strtoupper((string) ($section['heading'] ?? '')) === 'IURAN')->flatMap(fn ($section) => $section['items'] ?? [])->values() as $index => $item)
                        <tr><td>{{ $index + 1 }}</td><td>{{ $item['label'] ?? $item['name'] ?? '-' }}</td><td>{{ isset($item['amount']) ? 'Rp '.number_format((float) $item['amount'], 0, ',', '.') : ($item['rate_label'] ?? $item['rate'] ?? '-') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="sidikma-invoice-muted">Informasi tarif IURAN belum tersedia.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="sidikma-invoice-panel">
            <h2>Ketentuan Pembayaran IURAN</h2>
            <p class="sidikma-invoice-note">Pelunasan IURAN menjadi salah satu persyaratan untuk pengajuan perpanjangan SK Yayasan. Pastikan seluruh tagihan IURAN pada periode terkait telah diselesaikan sesuai ketentuan yang berlaku.</p>
        </section>

        <section class="sidikma-invoice-panel">
            <h2>Rincian Pembayaran IURAN</h2>
            @if (!empty($selectedIuranSummary))
                <select class="period-picker" aria-label="Pilih tahun akademik" wire:model.live="selectedIuranPeriod">
                    @foreach (($iuranPeriods ?? []) as $periodKey => $period)
                        <option value="{{ $periodKey }}" @selected($periodKey === ($selectedIuranPeriod ?? null))>{{ $period['label'] ?? '-' }}</option>
                    @endforeach
                </select>
                @foreach (($selectedIuranSummary['semesters'] ?? []) as $semesterKey => $semester)
                    @if ($semesterKey !== 'unknown')
                    <div class="sidikma-invoice-semester">
                        <h3>{{ $semester['label'] ?? '-' }}</h3>
                        @if (!empty($semester['components']))
                            <div class="sidikma-invoice-table-wrap" style="margin-top:.65rem">
                                <table>
                                    <thead><tr><th>Komponen IURAN</th><th>Jumlah</th><th>Tarif</th><th>Total Tagihan</th></tr></thead>
                                    <tbody>
                                    @foreach ($semester['components'] as $component)
                                        <tr><td>{{ $component['component'] ?? '-' }}</td><td>{{ $component['population'] ?? '-' }}</td><td>Rp {{ number_format((float) ($component['rate'] ?? 0), 0, ',', '.') }}</td><td>{{ $component['subtotal'] === null ? '-' : 'Rp '.number_format((float) $component['subtotal'], 0, ',', '.') }}</td></tr>
                                    @endforeach
                                    <tr><td colspan="3"><strong>TOTAL KESELURUHAN</strong></td><td><strong>Rp {{ number_format((float) ($semester['calculated_total'] ?? 0), 0, ',', '.') }}</strong></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            @if (!empty($semester['is_simulation']))<p class="sidikma-invoice-note">Simulasi berdasarkan data terkini. Rincian ini tidak mengubah nominal invoice resmi.</p>@endif
                        @else
                            <p class="sidikma-invoice-muted">Rincian komponen untuk periode ini belum tersedia.</p>
                        @endif
                        <div class="sidikma-invoice-meta">
                            <div><small>Invoice resmi</small><strong>Rp {{ number_format((float) ($semester['totalAmount'] ?? 0), 0, ',', '.') }}</strong></div>
                            <div><small>Sudah dibayar</small><strong style="color:var(--invoice-paid)">Rp {{ number_format((float) ($semester['paidAmount'] ?? 0), 0, ',', '.') }}</strong></div>
                            <div><small>Sisa pembayaran</small><strong style="color:var(--invoice-unpaid)">Rp {{ number_format((float) ($semester['unpaidAmount'] ?? 0), 0, ',', '.') }}</strong></div>
                            <div><small>Status</small><strong class="sidikma-invoice-status {{ ($semester['status'] ?? '') === 'Lunas' ? 'paid' : 'unpaid' }}">{{ $semester['status'] ?? 'Belum Lunas' }}</strong></div>
                        </div>
                        @foreach (($semester['invoices'] ?? []) as $invoice)
                            <div class="sidikma-invoice-actions">
                                @if (!empty($invoice['viewUrl']))<a class="sidikma-invoice-action view" href="{{ $invoice['viewUrl'] }}">Lihat</a>@endif
                                @if (!empty($invoice['proofUrl']))<a class="sidikma-invoice-action download" href="{{ $invoice['proofUrl'] }}">Download Bukti Pembayaran</a>@endif
                            </div>
                        @endforeach
                    </div>
                    @endif
                @endforeach
            @else
                <p class="sidikma-invoice-muted" style="margin-top:.75rem">Belum ada invoice IURAN untuk sekolah ini.</p>
            @endif
        </section>

        <h2>Daftar Seluruh Tagihan</h2>
    </div>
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
                    <select class="sidikma-invoice-period" wire:model.live="selectedIuranPeriod" style="width: 100%; padding: 0.6rem 0.75rem; background: white;">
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
            ['label' => 'Total Tagihan', 'value' => $totalAmount, 'icon' => 'heroicon-o-banknotes', 'class' => 'sidikma-invoice-stat--total'],
            ['label' => 'Sudah Lunas', 'value' => $paidAmount, 'icon' => 'heroicon-o-check-circle', 'class' => 'sidikma-invoice-stat--paid'],
            ['label' => 'Belum Lunas', 'value' => $unpaidAmount, 'icon' => 'heroicon-o-clock', 'class' => 'sidikma-invoice-stat--unpaid'],
        ] as $card)
            <div class="fi-section sidikma-invoice-stat {{ $card['class'] }}" style="padding: 1rem 1.25rem; display: flex; align-items: center; gap: 1rem;">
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
