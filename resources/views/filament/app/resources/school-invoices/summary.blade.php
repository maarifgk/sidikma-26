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
</div>
