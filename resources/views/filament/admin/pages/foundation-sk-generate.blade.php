<x-filament-panels::page>
    <div class="skx">
        @include('filament.foundation-sk.shell', ['current' => 'generate'])

        <div class="skx-hero">
            <h1>Generate SK Yayasan</h1>
            <p>Pilih periode dan template, tentukan sasaran, lalu buat PDF. Nomor SK, PDF, dan dokumen disimpan sekaligus: jika satu gagal, tidak ada nomor yang terpakai.</p>
        </div>

        <div class="skx-grid split">
            <section class="skx-card">
                <div class="skx-card-head"><h2>Parameter SK</h2><p>Sasaran dibatasi oleh pengaturan nomor pada periode terpilih.</p></div>
                <form wire:submit="generate" class="skx-card-body">
                    <div class="skx-grid cols-2">
                        <div class="skx-field"><label>Periode SK</label>
                            <select wire:model.live="periode" required><option value="">Pilih periode</option>@foreach($periodOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                            @error('periode')<p class="skx-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="skx-field"><label>Template SK</label>
                            <select wire:model.live="templateId" required><option value="">Pilih template</option>@foreach($templateOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                            @error('templateId')<p class="skx-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="skx-field"><label>Sekolah</label>
                            <select wire:model.live="schoolId"><option value="">— Pilih sekolah —</option>@foreach($schoolOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                            <small>Pilih sekolah untuk membuat SK seluruh guru/pegawai aktifnya.</small>
                            @error('schoolId')<p class="skx-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="skx-field"><label>Guru/Pegawai (opsional)</label>
                            <select wire:model.live="userId"><option value="">Semua guru/pegawai pada sekolah</option>@foreach($userOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                            <small>Isi jika hanya satu orang yang dibuatkan SK.</small>
                            @error('userId')<p class="skx-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <label class="skx-note" style="display:flex;gap:.6rem;align-items:flex-start;margin-top:1rem;cursor:pointer">
                        <input type="checkbox" wire:model.live="replaceExisting" style="margin-top:.2rem">
                        <span><strong>Buat ulang SK yang sudah ada.</strong> Jika dimatikan, guru yang sudah punya SK pada template dan tahun ini dilewati. Jika dinyalakan, SK lama diganti dan memakai nomor baru.</span>
                    </label>
                    <div class="skx-actions" style="justify-content:flex-end;margin-top:1.1rem">
                        <x-filament::button type="submit" icon="heroicon-o-document-arrow-down" wire:loading.attr="disabled" wire:target="generate">Generate &amp; Simpan PDF</x-filament::button>
                    </div>
                </form>
            </section>

            <aside class="skx-card skx-summary">
                <div class="skx-card-head"><h3>Ringkasan sebelum generate</h3></div>
                <div class="skx-card-body" style="display:grid;gap:.9rem">
                    @if(! $selectedSetting)
                        <div class="skx-note warn">Pilih periode yang aktif. Periode dibuat di menu <a class="skx-link" href="{{ \App\Filament\Resources\FoundationSkNumberSettings\FoundationSkNumberSettingResource::getUrl('index', panel: 'admin', isAbsolute: false) }}">Nomor SK</a>.</div>
                    @else
                        <dl>
                            <dt>Nomor berikutnya</dt><dd>{{ max($selectedSetting->nomor_awal, $selectedSetting->nomor_berikutnya) }}</dd>
                            <dt>Nomor akhir</dt><dd>{{ $selectedSetting->nomor_akhir ?? 'Tanpa batas' }}</dd>
                            <dt>Sisa nomor</dt><dd>{{ $remainingNumbers ?? '∞' }}</dd>
                            <dt>Sasaran dipilih</dt><dd>{{ $targetCount }} orang</dd>
                            <dt>Sudah punya SK</dt><dd>{{ $existingCount }}</dd>
                            <dt>SK baru dibuat</dt><dd>{{ $newCount }}</dd>
                        </dl>
                        @if($remainingNumbers !== null && $newCount > $remainingNumbers)
                            <div class="skx-note warn">Nomor tidak cukup: butuh {{ $newCount }}, tersedia {{ $remainingNumbers }}. Perbesar rentang di menu Nomor SK.</div>
                        @elseif($targetCount === 0)
                            <div class="skx-note">Pilih sekolah atau guru untuk melihat jumlah SK yang akan dibuat.</div>
                        @elseif($newCount === 0)
                            <div class="skx-note">Semua sasaran sudah punya SK. Nyalakan opsi “Buat ulang” jika ingin menggantinya.</div>
                        @else
                            <div class="skx-note ok">{{ $newCount }} SK siap dibuat.</div>
                        @endif
                        @if($selectedSetting->nomor_text)<small style="color:var(--skx-muted)">Teks nomor: {{ $selectedSetting->nomor_text }}</small>@endif
                    @endif
                </div>
            </aside>
        </div>

        @if($generated !== [])
            <section class="skx-card">
                <div class="skx-card-head"><h3>Hasil generate terakhir</h3><p>{{ count($generated) }} SK dibuat @if($skippedNames !== []), {{ count($skippedNames) }} dilewati karena sudah ada: {{ implode(', ', array_slice($skippedNames, 0, 5)) }}@if(count($skippedNames) > 5) dan lainnya @endif @endif</p></div>
                <div class="skx-table-wrap"><table class="skx-table"><thead><tr><th>No.</th><th>Guru/Pegawai</th><th>Aksi</th></tr></thead><tbody>
                    @foreach($generated as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item['name'] }}</td><td><a class="skx-link" href="{{ $item['url'] }}" target="_blank">Unduh PDF</a></td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif

        <section class="skx-card">
            <div class="skx-card-head"><h3>Riwayat generate</h3><p>50 dokumen terbaru. Daftar lengkap ada di menu Dokumen SK.</p></div>
            <div class="skx-table-wrap"><table class="skx-table">
                <thead><tr><th>No.</th><th>Guru/Pegawai</th><th>Sekolah</th><th>Tahun</th><th>Template</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($history as $document)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $document->user?->name ?? '-' }}</td><td>{{ $document->user?->employee?->school?->name ?? '-' }}</td><td>{{ $document->tahun_sk }}</td><td>{{ $document->template?->name ?? '-' }}</td><td>{{ $document->created_at?->format('d-m-Y H:i') }}</td><td><a class="skx-link" href="{{ route('foundation-sk.documents.download', $document) }}" target="_blank">Unduh</a></td></tr>
                @empty
                    <tr><td colspan="7"><div class="skx-empty">Belum ada SK yang digenerate.</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    </div>
</x-filament-panels::page>
