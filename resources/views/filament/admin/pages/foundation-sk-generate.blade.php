<x-filament-panels::page>
    <div class="skx">
        @include('filament.foundation-sk.shell', ['current' => 'generate'])

        @if(! $batch)
            {{-- ===================== DAFTAR + BUAT GENERATE BARU ===================== --}}
            <div class="skx-hero">
                <h1>Generate SK Yayasan</h1>
                <p>Alurnya: <strong>buat generate baru</strong> → sistem membuat <strong>draft</strong> otomatis → <strong>tinjau &amp; ubah</strong> → <strong>generate PDF</strong>. Nomor SK diatur di sini; nomor baru dikunci saat PDF digenerate.</p>
            </div>

            <section class="skx-card">
                <div class="skx-card-head"><h2>Buat generate baru</h2><p>Template sudah ada? Tinggal isi empat bagian di bawah.</p></div>
                <form wire:submit="createBatch" class="skx-card-body" style="display:grid;gap:1.4rem">
                    <div>
                        <h3 class="skx-step-title">1. Nama &amp; template</h3>
                        <div class="skx-grid cols-2">
                            <div class="skx-field"><label>Nama generate</label><input type="text" wire:model="name" placeholder="Contoh: Perpanjangan SK Guru Januari 2027" required>@error('name')<p class="skx-error">{{ $message }}</p>@enderror</div>
                            <div class="skx-field"><label>Template SK</label><select wire:model.live="templateId" required><option value="">Pilih template</option>@foreach($templateOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select>@error('templateId')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        </div>
                    </div>

                    <div>
                        <h3 class="skx-step-title">2. Sasaran penerima SK</h3>
                        <div class="skx-grid cols-2">
                            <div class="skx-field"><label>Sasaran</label>
                                <select wire:model.live="scope">
                                    <option value="period">Per periode perpanjangan (Januari/Juli)</option>
                                    <option value="school">Per sekolah</option>
                                    <option value="user">Per guru/pegawai</option>
                                </select>
                            </div>
                            @if($scope !== 'user')
                                <div class="skx-field"><label>Periode perpanjangan {{ $scope === 'school' ? '(opsional)' : '' }}</label>
                                    <select wire:model.live="decreePeriod"><option value="">{{ $scope === 'school' ? 'Semua periode' : 'Pilih periode' }}</option>@foreach($periodOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                                    @error('decreePeriod')<p class="skx-error">{{ $message }}</p>@enderror
                                </div>
                            @endif
                            <div class="skx-field"><label>Sekolah {{ $scope === 'period' ? '(opsional, untuk mempersempit)' : '' }}</label>
                                <select wire:model.live="schoolId"><option value="">{{ $scope === 'school' ? 'Pilih sekolah' : 'Semua sekolah' }}</option>@foreach($schoolOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select>
                                @error('schoolId')<p class="skx-error">{{ $message }}</p>@enderror
                            </div>
                            @if($scope === 'user')
                                <div class="skx-field"><label>Guru/Pegawai</label>
                                    <select wire:model.live="userId"><option value="">Pilih guru/pegawai</option>@foreach($userOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select>
                                    <small>Persempit dengan memilih sekolah dulu.</small>
                                    @error('userId')<p class="skx-error">{{ $message }}</p>@enderror
                                </div>
                            @endif
                        </div>
                        <div class="skx-note {{ $targetCount > 0 ? 'ok' : '' }}" style="margin-top:.8rem">
                            @if($targetCount > 0)<strong>{{ $targetCount }} guru/pegawai aktif</strong> akan dibuatkan draft: {{ implode(', ', $targetNames) }}@if($targetCount > 5) dan {{ $targetCount - 5 }} lainnya @endif.
                            @else Pilih sasaran untuk melihat jumlah penerima.@endif
                        </div>
                    </div>

                    <div>
                        <h3 class="skx-step-title">3. Nomor SK</h3>
                        <div class="skx-grid cols-4">
                            <div class="skx-field"><label>Nomor mulai</label><input type="number" min="1" wire:model.live.debounce.400ms="nomorAwal" required>@error('nomorAwal')<p class="skx-error">{{ $message }}</p>@enderror</div>
                            <div class="skx-field"><label>Jumlah digit</label><input type="number" min="1" max="10" wire:model.live.debounce.400ms="digitNomor" required></div>
                            <div class="skx-field" style="grid-column:span 2"><label>Teks setelah nomor</label><input type="text" wire:model.live.debounce.400ms="nomorText" placeholder="SK.LPM.GK/@{{bulan_romawi}}/@{{tahun}}"><small>Boleh memakai <code>@{{tahun}}</code> dan <code>@{{bulan_romawi}}</code> (dari tanggal SK).</small></div>
                        </div>
                        @php
                            try { $sample = \App\Services\FoundationSkBatchService::formatNumber(max(1, (int) $nomorAwal), max(1, (int) $digitNomor), $nomorText, \Carbon\Carbon::parse($tanggalSk ?: now())); } catch (\Throwable) { $sample = '-'; }
                        @endphp
                        <div class="skx-note" style="margin-top:.8rem">Contoh nomor pertama: <strong>{{ $sample }}</strong>@if($lastUsed) · nomor terakhir yang sudah dipakai dengan teks yang sama: <strong>{{ $lastUsed }}</strong>@endif</div>
                    </div>

                    <div>
                        <h3 class="skx-step-title">4. Tanggal, masa berlaku &amp; penandatangan</h3>
                        <div class="skx-grid cols-3">
                            <div class="skx-field"><label>Tanggal SK</label><input type="date" wire:model.live="tanggalSk" required>@error('tanggalSk')<p class="skx-error">{{ $message }}</p>@enderror</div>
                            <div class="skx-field"><label>Masa berlaku: mulai tanggal</label><input type="date" wire:model="berlakuMulai">@error('berlakuMulai')<p class="skx-error">{{ $message }}</p>@enderror</div>
                            <div class="skx-field"><label>Masa berlaku: sampai tanggal</label><input type="date" wire:model="berlakuSampai">@error('berlakuSampai')<p class="skx-error">{{ $message }}</p>@enderror</div>
                            <div class="skx-field"><label>Nama penandatangan</label><input type="text" wire:model="signerName"></div>
                            <div class="skx-field"><label>Jabatan penandatangan</label><input type="text" wire:model="signerTitle"></div>
                        </div>
                        <small style="color:var(--skx-muted)">Penandatangan: nilai awal dari template, kosongkan untuk memakai isi template. Masa berlaku tampil di SK pada penanda <code>@{{tanggal_mulai}}</code>/<code>&lt;&lt;Tanggal Berlaku&gt;&gt;</code> dan <code>@{{tanggal_selesai}}</code>/<code>&lt;&lt;Tanggal Berakhir&gt;&gt;</code>; kosongkan untuk memakai tanggal penugasan guru.</small>
                    </div>

                    <div class="skx-actions" style="justify-content:flex-end"><x-filament::button type="submit" icon="heroicon-o-document-plus" wire:loading.attr="disabled" wire:target="createBatch" :disabled="$targetCount === 0">Buat draft</x-filament::button></div>
                </form>
            </section>

            <section class="skx-card">
                <div class="skx-card-head"><h3>Generate sebelumnya</h3><p>20 terbaru. Buka untuk melanjutkan peninjauan draft.</p></div>
                <div class="skx-table-wrap"><table class="skx-table">
                    <thead><tr><th>Nama</th><th>Template</th><th>Sasaran</th><th>Draft</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($batches as $item)
                        <tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->template?->name ?? '-' }}</td><td>{{ $item->scopeLabel() }}</td><td>{{ $item->generated_count }}/{{ $item->drafts_count }} PDF</td>
                            <td>@if($item->status === 'generated')<span class="skx-badge ok">Selesai</span>@else<span class="skx-badge">Draft</span>@endif</td>
                            <td>{{ $item->created_at?->format('d-m-Y H:i') }}</td><td><a href="#" class="skx-link" wire:click.prevent="openBatch({{ $item->id }})">Buka</a></td></tr>
                    @empty
                        <tr><td colspan="7"><div class="skx-empty">Belum ada generate. Buat yang pertama di atas.</div></td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>
        @else
            {{-- ===================== DETAIL: TINJAU DRAFT & GENERATE PDF ===================== --}}
            <div class="skx-hero">
                <div class="skx-actions" style="justify-content:space-between">
                    <div><h1>{{ $batch->name }}</h1><p>{{ $batch->template?->name }} · {{ $batch->scopeLabel() }} · {{ $drafts->count() }} penerima</p></div>
                    <a href="#" class="skx-link" wire:click.prevent="backToList">← Semua generate</a>
                </div>
            </div>

            <section class="skx-card">
                <div class="skx-card-head"><h3>Pengaturan umum</h3><p>Diterapkan ke semua draft yang belum digenerate. Nomor per guru tetap bisa diubah di tabel.</p></div>
                <div class="skx-card-body" style="display:grid;gap:.9rem">
                    <div class="skx-grid cols-4">
                        <div class="skx-field"><label>Nomor mulai</label><input type="number" min="1" wire:model="batchForm.nomor_awal">@error('batchForm.nomor_awal')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        <div class="skx-field"><label>Jumlah digit</label><input type="number" min="1" max="10" wire:model="batchForm.digit_nomor"></div>
                        <div class="skx-field" style="grid-column:span 2"><label>Teks setelah nomor</label><input type="text" wire:model="batchForm.nomor_text"></div>
                        <div class="skx-field"><label>Tanggal SK</label><input type="date" wire:model="batchForm.tanggal_sk">@error('batchForm.tanggal_sk')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        <div class="skx-field"><label>Berlaku mulai</label><input type="date" wire:model="batchForm.berlaku_mulai">@error('batchForm.berlaku_mulai')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        <div class="skx-field"><label>Berlaku sampai</label><input type="date" wire:model="batchForm.berlaku_sampai">@error('batchForm.berlaku_sampai')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        <div class="skx-field" style="grid-column:span 2"><label>Nama penandatangan</label><input type="text" wire:model="batchForm.signer_name"></div>
                        <div class="skx-field"><label>Jabatan penandatangan</label><input type="text" wire:model="batchForm.signer_title"></div>
                    </div>
                    @if($pending > 0)
                        <div class="skx-actions" style="justify-content:flex-end">
                            <x-filament::button color="gray" wire:click="saveBatch(false)" wire:loading.attr="disabled">Terapkan ke semua draft</x-filament::button>
                            <x-filament::button color="gray" wire:click="saveBatch(true)" wire:confirm="Nomor semua draft akan disusun ulang berurutan dari nomor mulai. Lanjutkan?" wire:loading.attr="disabled">Terapkan &amp; susun ulang nomor</x-filament::button>
                        </div>
                    @endif
                </div>
            </section>

            <section class="skx-card">
                <div class="skx-card-head"><h3>Draft SK ({{ $pending }} menunggu, {{ $done }} sudah PDF)</h3><p>Periksa tiap baris. <strong>Preview</strong> membuka PDF sesuai template dengan data guru tanpa menyimpan apa pun.</p></div>
                <div class="skx-table-wrap"><table class="skx-table">
                    <thead><tr><th>No.</th><th>Guru/Pegawai</th><th>Nomor urut</th><th>Nomor SK</th><th>Tanggal SK</th><th>Masa berlaku</th><th>Penandatangan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach($drafts as $draft)
                        @php($locked = $draft->isGenerated())
                        @php($hasExisting = ! $locked && in_array($draft->user_id.'-'.$draft->tanggal_sk->year, $existingKeys, true))
                        <tr wire:key="draft-{{ $draft->id }}">
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $draft->user?->name }}</strong><br><small style="color:var(--skx-muted)">{{ $draft->user?->employee?->school?->name ?? '-' }}</small></td>
                            <td style="width:7rem"><input type="number" min="1" style="width:100%" class="skx-mini" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.nomor_urut" wire:change="saveDraft({{ $draft->id }})">@error("edits.{$draft->id}.nomor_urut")<p class="skx-error">{{ $message }}</p>@enderror</td>
                            <td style="white-space:nowrap">{{ $draft->nomor_sk }}</td>
                            <td style="width:9.5rem"><input type="date" class="skx-mini" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.tanggal_sk" wire:change="saveDraft({{ $draft->id }})"></td>
                            <td style="width:9.5rem"><input type="date" class="skx-mini" title="Berlaku mulai" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.berlaku_mulai" wire:change="saveDraft({{ $draft->id }})"><input type="date" class="skx-mini" title="Berlaku sampai" style="margin-top:.25rem" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.berlaku_sampai" wire:change="saveDraft({{ $draft->id }})">@error("edits.{$draft->id}.berlaku_sampai")<p class="skx-error">{{ $message }}</p>@enderror</td>
                            <td style="min-width:14rem"><input type="text" class="skx-mini" placeholder="Nama" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.signer_name" wire:change="saveDraft({{ $draft->id }})"><input type="text" class="skx-mini" placeholder="Jabatan" style="margin-top:.25rem" @disabled($locked) wire:model.blur="edits.{{ $draft->id }}.signer_title" wire:change="saveDraft({{ $draft->id }})"></td>
                            <td>@if($locked)<span class="skx-badge ok">PDF siap</span>@elseif($hasExisting)<span class="skx-badge warn">Sudah punya SK</span>@else<span class="skx-badge">Draft</span>@endif</td>
                            <td style="white-space:nowrap">
                                @if($locked && $draft->document)<a class="skx-link" href="{{ route('foundation-sk.documents.download', $draft->document) }}" target="_blank">Unduh</a>
                                @else<a class="skx-link" href="{{ route('foundation-sk.drafts.preview', $draft) }}" target="_blank">Preview</a> ·
                                    <a href="#" class="skx-link" style="color:var(--skx-danger)" wire:click.prevent="deleteDraft({{ $draft->id }})" wire:confirm="Hapus draft untuk {{ $draft->user?->name }}?">Hapus</a>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>

                <div class="skx-card-body" style="border-top:1px solid var(--skx-line);display:grid;gap:.6rem">
                    <strong>Tambah guru/pegawai ke daftar ini</strong>
                    <div class="skx-grid cols-3" style="align-items:end">
                        <div class="skx-field"><label>Cari nama atau NUPTK</label><input type="text" wire:model.live.debounce.400ms="addSearch" placeholder="Ketik nama…"></div>
                        <div class="skx-field"><label>Guru/pegawai ({{ $candidates->count() }} ditampilkan)</label>
                            <select wire:model="addUserId">
                                <option value="">— pilih —</option>
                                @foreach($candidates as $candidate)<option value="{{ $candidate->user_id }}">{{ $candidate->name }} — {{ $candidate->school?->name ?? 'tanpa sekolah' }}</option>@endforeach
                            </select></div>
                        <div><x-filament::button color="gray" icon="heroicon-o-plus" wire:click="addDraft" wire:loading.attr="disabled" wire:target="addDraft">Tambah ke draft</x-filament::button></div>
                    </div>
                    <small style="color:var(--skx-muted)">Draft baru memakai pengaturan batch dan nomor urut berikutnya. Hanya guru aktif yang belum ada di daftar yang muncul. Untuk menghapus, pakai tautan “Hapus” di baris draft.</small>
                </div>

                @if($pending > 0)
                    <div class="skx-card-body" style="border-top:1px solid var(--skx-line);display:grid;gap:.8rem">
                        <label class="skx-note" style="display:flex;gap:.6rem;align-items:flex-start;cursor:pointer"><input type="checkbox" wire:model.live="replaceExisting" style="margin-top:.2rem"><span><strong>Ganti SK yang sudah ada.</strong> Guru bertanda “Sudah punya SK” dilewati kecuali opsi ini dinyalakan; jika dinyalakan, SK lama diganti dengan nomor draft ini.</span></label>
                        <div class="skx-actions" style="justify-content:space-between">
                            <a href="#" class="skx-link" style="color:var(--skx-danger)" wire:click.prevent="deleteBatch" wire:confirm="Hapus seluruh generate ini beserta draftnya?">Hapus generate</a>
                            <x-filament::button icon="heroicon-o-document-arrow-down" wire:click="generatePdf" wire:confirm="Generate {{ $pending }} PDF sekarang? Nomor SK akan dikunci." wire:loading.attr="disabled" wire:target="generatePdf">Generate PDF ({{ $pending }})</x-filament::button>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-filament-panels::page>
