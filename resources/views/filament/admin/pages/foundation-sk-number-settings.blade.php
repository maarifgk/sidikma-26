<x-filament-panels::page>
    <div class="sk-number-page" style="width:100%;max-width:100%;min-width:0;overflow-x:hidden">
        <style>
            .sk-number-page{display:grid;gap:1rem}.sk-number-page .sk-panel{border:1px solid #e2e8f0;border-radius:1rem;background:#fff;box-shadow:0 4px 16px rgba(15,23,42,.06)}.sk-number-page .sk-hero{padding:1.25rem 1.35rem;background:linear-gradient(135deg,#ecfdf5,#f8fafc 70%);border-color:#bbf7d0}.sk-number-page .sk-hero h2{margin:0;color:#064e3b;font-size:1.15rem;font-weight:750}.sk-number-page .sk-hero p{margin:.35rem 0 0;color:#64748b;font-size:.88rem}.sk-number-page .sk-help{padding:1rem 1.25rem}.sk-number-page .sk-help h2{margin:0 0 .65rem;color:#0f766e;font-size:.9rem;font-weight:700}.sk-number-page .sk-help-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem 1.5rem;color:#475569;font-size:.8rem}.sk-number-page .sk-help-grid code{padding:.15rem .35rem;border-radius:.35rem;background:#dcfce7;color:#047857;font-size:.76rem}.sk-number-page .sk-table-panel{overflow:hidden}.sk-number-page .sk-table-wrap{overflow-x:auto}.sk-number-page table{min-width:1550px}.sk-number-page thead{background:#f8fafc}.sk-number-page th{padding:.8rem 1rem;color:#64748b;font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}.sk-number-page td{padding:.85rem 1rem;border-top:1px solid #f1f5f9;vertical-align:top}.sk-number-page input,.sk-number-page select{border-radius:.55rem!important;border-color:#cbd5e1!important}.sk-number-page .sk-footer{display:flex;justify-content:flex-end;gap:.65rem;padding:1rem 1.25rem}.dark .sk-number-page .sk-panel{border-color:#334155;background:#0f172a}.dark .sk-number-page .sk-hero{background:linear-gradient(135deg,#064e3b,#0f172a);border-color:#166534}.dark .sk-number-page .sk-hero h2{color:#d1fae5}.dark .sk-number-page .sk-hero p{color:#94a3b8}.dark .sk-number-page thead{background:#111827}.dark .sk-number-page td{border-color:#1e293b}@media(max-width:700px){.sk-number-page .sk-help-grid{grid-template-columns:1fr}.sk-number-page .sk-footer{flex-direction:column}.sk-number-page .sk-footer>*{width:100%}}
            .sk-number-page,.sk-number-page .sk-panel{width:100%;min-width:0;max-width:100%;}
            .sk-number-page .sk-table-panel{overflow:hidden;}
            .sk-number-page .sk-table-wrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;overflow-y:hidden;}
            .sk-number-page table{width:100%;min-width:0!important;border-collapse:separate;border-spacing:0 1rem;}
            .sk-number-page thead{display:none}
            .sk-number-page tbody{display:grid;gap:1rem}
            .sk-number-page tbody tr{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;padding:1.1rem;border:1px solid #e2e8f0;border-radius:.85rem;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.04)}
            .sk-number-page tbody td{display:flex;min-width:0;flex-direction:column;gap:.25rem;padding:0;border:0}
            .sk-number-page tbody td:before{color:#64748b;font-size:.68rem;font-weight:750;letter-spacing:.03em;text-transform:uppercase}
            .sk-number-page tbody td:nth-child(1):before{content:'Periode'}.sk-number-page tbody td:nth-child(2):before{content:'Format nomor SK'}.sk-number-page tbody td:nth-child(3):before{content:'Digit nomor'}.sk-number-page tbody td:nth-child(4):before{content:'Nomor mulai'}.sk-number-page tbody td:nth-child(5):before{content:'Nomor akhir'}.sk-number-page tbody td:nth-child(6):before{content:'Nomor berikutnya'}.sk-number-page tbody td:nth-child(7):before{content:'Teks nomor'}.sk-number-page tbody td:nth-child(8):before{content:'Berlaku untuk sekolah'}.sk-number-page tbody td:nth-child(9):before{content:'Guru/pegawai khusus'}.sk-number-page tbody td:nth-child(10):before{content:'Status'}
            .sk-number-page tbody td:first-child{grid-column:1/-1;display:block;padding-bottom:.65rem;border-bottom:1px solid #e2e8f0}.sk-number-page tbody td:first-child:before{display:block;margin-bottom:.25rem}.sk-number-page tbody td:first-child input{font-size:1rem;font-weight:750}
            .sk-number-page tbody tr:has(td[colspan]){display:block;text-align:center}
            .sk-number-page tbody td input,.sk-number-page tbody td select{min-width:0}
            .sk-number-page tbody td:last-child{align-items:flex-start}.sk-number-page tbody td:last-child input{width:1.15rem!important;margin-top:.3rem}
            .dark .sk-number-page tbody tr{border-color:#334155;background:#0f172a}.dark .sk-number-page tbody td:first-child{border-color:#334155}
            @media(max-width:1100px){.sk-number-page tbody tr{grid-template-columns:repeat(3,minmax(0,1fr))}}
            @media(max-width:700px){.sk-number-page tbody tr{grid-template-columns:repeat(2,minmax(0,1fr));padding:.9rem}.sk-number-page tbody td:nth-child(1),.sk-number-page tbody td:nth-child(2),.sk-number-page tbody td:nth-child(8),.sk-number-page tbody td:nth-child(9){grid-column:1/-1}}
            @media(max-width:480px){.sk-number-page tbody tr{grid-template-columns:1fr}.sk-number-page tbody td{grid-column:1/-1!important}}
            /* Pola tabel standar Master Data: ringkas, sejajar, dan scroll hanya di dalam tabel. */
            .sk-number-page table{display:table;width:max-content;min-width:100%;border-collapse:collapse;border-spacing:0}
            .sk-number-page thead{display:table-header-group}
            .sk-number-page tbody{display:table-row-group}
            .sk-number-page tbody tr{display:table-row;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
            .sk-number-page tbody td{display:table-cell;padding:.75rem 1rem;border-top:1px solid #e2e8f0;vertical-align:top}
            .sk-number-page tbody td:before{display:none!important;content:none!important}
            .sk-number-page tbody td:first-child{display:table-cell;grid-column:auto;padding-bottom:.75rem;border-bottom:0}
            .sk-number-page tbody td:last-child{display:table-cell;align-items:initial}
            .sk-number-page tbody tr:has(td[colspan]){display:table-row;text-align:center}
            .dark .sk-number-page tbody td{border-color:#334155}
            .sk-number-page .sk-panel,.sk-number-page .sk-table-wrap{width:100%;max-width:100%;min-width:0;overflow:hidden}
            .sk-number-page .sk-table-wrap{overflow-x:auto;overflow-y:hidden}
            .sk-number-page table{width:100%;max-width:100%;table-layout:fixed}
            .sk-number-page th,.sk-number-page td{max-width:0;overflow-wrap:anywhere;word-break:break-word}
            .sk-number-page input,.sk-number-page select,.sk-number-page textarea{display:block;width:100%;max-width:100%;min-width:0;box-sizing:border-box}
            .sk-number-page select[multiple]{white-space:normal}
            .sk-number-page .sk-help-grid>div,.sk-number-page .sk-hero p{min-width:0;overflow-wrap:anywhere}
        </style>
        <section class="sk-panel sk-hero">
            <h2>Pengaturan Nomor SK Yayasan</h2>
            <p>Atur rentang nomor, format teks, periode perpanjangan, serta sasaran sekolah dan guru yang dapat menggunakan nomor SK.</p>
        </section>
        <div id="number-placeholders" class="sk-panel sk-help" style="display:none">
            <h2 class="mb-3 text-lg font-semibold">Placeholder Nomor</h2>
            <div class="sk-help-grid">
                <div><code>@{{nomor_urut}}</code> — Nomor urut dengan nol di depan sesuai digit</div>
                <div><code>@{{nomor_urut_raw}}</code> — Nomor urut tanpa nol di depan</div>
                <div><code>@{{teks_nomor_sk}}</code> — Teks nomor SK yayasan saat generate</div>
                <div><code>@{{periode}}</code> — Nama periode</div>
                <div><code>@{{periode_upper}}</code> — Nama periode huruf besar</div>
                <div><code>@{{tahun}}</code> — Tahun sekarang</div>
                <div><code>@{{bulan_romawi}}</code> — Bulan sekarang dalam angka Romawi</div>
            </div>
        </div>

        <form wire:submit="saveSettings" class="space-y-5">
            <div class="sk-panel sk-table-panel">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700"><h3 class="text-base font-semibold text-gray-900 dark:text-white">Rentang nomor berdasarkan periode</h3><p class="mt-1 text-xs text-gray-500">Periode otomatis tersedia untuk Januari dan Juli setiap tahun.</p></div>
                <div class="sk-table-wrap">
                <table class="w-full min-w-[1550px] text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <tr><th class="w-48 px-4 py-3">Periode</th><th class="min-w-[360px] px-4 py-3">Format Nomor SK</th><th class="w-28 px-4 py-3">Digit</th><th class="w-32 px-4 py-3">Nomor Mulai</th><th class="w-32 px-4 py-3">Nomor Akhir</th><th class="w-40 px-4 py-3">Nomor Berikutnya</th><th class="min-w-[220px] px-4 py-3">Teks Nomor</th><th class="min-w-[230px] px-4 py-3">Sekolah</th><th class="min-w-[280px] px-4 py-3">Guru/Pegawai Khusus</th><th class="w-24 px-4 py-3">Aktif</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($settings as $index => $row)
                            <tr>
                                <td class="px-4 py-3 align-top"><input wire:model="settings.{{ $index }}.periode" class="fi-input w-full border-0 bg-transparent px-0 font-semibold text-gray-500 shadow-none" maxlength="50" readonly></td>
                                <td class="px-4 py-3 align-top"><input wire:model="settings.{{ $index }}.nomor_pattern" class="fi-input w-full"><p class="mt-2 text-xs text-gray-500">Contoh: @{{nomor_urut}}/@{{teks_nomor_sk}}/@{{periode}}/@{{tahun}}</p></td>
                                <td class="px-4 py-3 align-top"><input type="number" wire:model="settings.{{ $index }}.digit_nomor" class="fi-input w-full"></td>
                                <td class="px-4 py-3 align-top"><input type="number" wire:model="settings.{{ $index }}.nomor_awal" class="fi-input w-full"></td>
                                <td class="px-4 py-3 align-top"><input type="number" wire:model="settings.{{ $index }}.nomor_akhir" class="fi-input w-full" placeholder="Tanpa batas"></td>
                                <td class="px-4 py-3 align-top"><input type="number" wire:model="settings.{{ $index }}.nomor_berikutnya" class="fi-input w-full"> @error("settings.{$index}.nomor_berikutnya")<p class="mt-1 text-xs text-danger-600">{{ $message }}</p>@enderror</td>
                                <td class="px-4 py-3 align-top"><input wire:model="settings.{{ $index }}.nomor_text" class="fi-input w-full" placeholder="Contoh: SK Yayasan"></td>
                                <td class="px-4 py-3 align-top"><select wire:model="settings.{{ $index }}.school_ids" multiple class="fi-input min-h-24 w-full"><option value="">Semua sekolah</option>@foreach ($schoolOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select><p class="mt-1 text-xs text-gray-500">Kosong = semua sekolah.</p></td>
                                <td class="px-4 py-3 align-top"><select wire:model="settings.{{ $index }}.user_ids" multiple class="fi-input min-h-24 w-full"><option value="">Semua guru/pegawai</option>@foreach ($userOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select><p class="mt-1 text-xs text-gray-500">Jika diisi, hanya guru/pegawai ini yang boleh memakai rentang.</p></td>
                                <td class="px-4 py-3 align-top text-center"><input type="checkbox" wire:model="settings.{{ $index }}.is_active" class="fi-checkbox"></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Belum ada pengaturan nomor SK.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>
            @error('settings')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
            <div class="sk-footer">
                <x-filament::button color="gray" tag="a" :href="\App\Filament\Resources\FoundationSkTemplates\FoundationSkTemplateResource::getUrl('index', panel: 'admin', isAbsolute: false)">Kembali</x-filament::button>
                <x-filament::button type="submit">Simpan Pengaturan</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
