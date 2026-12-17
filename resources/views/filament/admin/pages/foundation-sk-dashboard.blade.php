@php($skCanManage = (bool) (auth()->user()?->isAdminInduk() || auth()->user()?->can('sk-yayasan.manage')))
<div class="skx">
    @include('filament.foundation-sk.shell', ['current' => 'dashboard'])

    <div class="skx-hero">
        <h1>SK Yayasan</h1>
        <p>Alur kerja: siapkan <strong>Template</strong>, atur <strong>Nomor SK</strong>, <strong>Generate</strong> PDF, lalu bagikan lewat <strong>Dokumen SK</strong>. Untuk SK yang sudah jadi (scan/PDF dari luar), gunakan upload di bawah.</p>
    </div>

    @if(session('success'))<div class="skx-note ok">{{ session('success') }}</div>@endif

    <section class="skx-grid cols-4">
        <div class="skx-card skx-stat"><div class="skx-card-body"><span>Template SK</span><strong>{{ number_format($totalTemplates) }}</strong></div></div>
        <div class="skx-card skx-stat"><div class="skx-card-body"><span>Total dokumen SK</span><strong>{{ number_format($totalDocuments) }}</strong></div></div>
        <div class="skx-card skx-stat"><div class="skx-card-body"><span>Dokumen tahun {{ now()->year }}</span><strong>{{ number_format($currentYearDocuments) }}</strong></div></div>
        <div class="skx-card skx-stat"><div class="skx-card-body"><span>Penerima SK</span><strong>{{ number_format($connectedUsers) }}</strong></div></div>
    </section>

    @if($skCanManage)
        <section class="skx-grid cols-2">
            <div class="skx-card">
                <div class="skx-card-head"><h3>Upload SK untuk satu admin sekolah</h3><p>Untuk file SK yang sudah jadi (PDF/JPG/PNG, maks. 10 MB).</p></div>
                <form wire:submit="uploadToSchoolAdmin" class="skx-card-body" style="display:grid;gap:.85rem">
                    <div class="skx-field"><label>Admin sekolah/madrasah</label><select wire:model="uploadAdminId" required><option value="">Pilih admin</option>@foreach($adminRecipients as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('uploadAdminId')<p class="skx-error">{{ $message }}</p>@enderror</div>
                    <div class="skx-grid cols-2">
                        <div class="skx-field"><label>Tahun SK</label><input type="number" wire:model="tahunSk" required>@error('tahunSk')<p class="skx-error">{{ $message }}</p>@enderror</div>
                        <div class="skx-field"><label>Template (opsional)</label><select wire:model="skTemplateId"><option value="">Tanpa template</option>@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></div>
                    </div>
                    <div class="skx-field"><label>File SK</label><input type="file" wire:model="uploadFile" accept=".pdf,.jpg,.jpeg,.png" required>@error('uploadFile')<p class="skx-error">{{ $message }}</p>@enderror</div>
                    <div class="skx-actions" style="justify-content:flex-end"><x-filament::button type="submit" wire:loading.attr="disabled" wire:target="uploadFile,uploadToSchoolAdmin">Kirim SK</x-filament::button></div>
                </form>
            </div>

            <div class="skx-card">
                <div class="skx-card-head"><h3>Import banyak file SK</h3><p>Nama file dicocokkan otomatis ke guru lewat NIS, NUPTK, NIP, atau nama.</p></div>
                <form wire:submit="importBatch" class="skx-card-body" style="display:grid;gap:.85rem">
                    <div class="skx-grid cols-2">
                        <div class="skx-field"><label>Tahun SK</label><input type="number" wire:model="tahunSk" required></div>
                        <div class="skx-field"><label>Template</label><select wire:model="skTemplateId" required><option value="">Pilih template</option>@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select>@error('skTemplateId')<p class="skx-error">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="skx-field"><label>Batasi ke sekolah (opsional)</label><select wire:model="schoolId"><option value="">Semua sekolah</option>@foreach($schools as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                    <div class="skx-field"><label>File SK (boleh banyak)</label><input type="file" wire:model="files" multiple accept=".pdf,.jpg,.jpeg,.png">@error('files')<p class="skx-error">{{ $message }}</p>@enderror @error('files.*')<p class="skx-error">{{ $message }}</p>@enderror</div>
                    <div class="skx-actions" style="justify-content:flex-end"><x-filament::button type="submit" wire:loading.attr="disabled" wire:target="files,importBatch">Import &amp; Cocokkan</x-filament::button></div>
                </form>
            </div>
        </section>

        @if($result !== [])
            <section class="skx-card">
                <div class="skx-card-head"><h3>Hasil import terakhir</h3><p>{{ $result['total_files'] }} file diproses: {{ $result['matched_count'] }} baru, {{ $result['updated_count'] }} diperbarui.</p></div>
                @foreach(['unmatched_files' => 'Tidak ditemukan pasangannya', 'ambiguous_files' => 'Cocok ke lebih dari satu orang', 'error_files' => 'Gagal disimpan'] as $key => $label)
                    @if(! empty($result[$key]))<div class="skx-card-body"><div class="skx-note warn"><strong>{{ $label }} ({{ count($result[$key]) }}):</strong> {{ implode(', ', $result[$key]) }}</div></div>@endif
                @endforeach
            </section>
        @endif
    @endif

    <section class="skx-card">
        <div class="skx-card-head"><h3>Dokumen terbaru</h3><p>10 dokumen terakhir. <a class="skx-link" href="{{ \App\Filament\Resources\FoundationSkDocuments\FoundationSkDocumentResource::getUrl('index', panel: 'admin', isAbsolute: false) }}">Lihat semua dokumen</a></p></div>
        <div class="skx-table-wrap"><table class="skx-table">
            <thead><tr><th>Penerima</th><th>Sekolah</th><th>Tahun</th><th>Template</th><th>Sumber</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($documents as $doc)
                <tr><td>{{ $doc->user?->name ?? '-' }}</td><td>{{ $doc->user?->employee?->school?->name ?? $doc->user?->memberships?->first()?->school?->name ?? '-' }}</td><td>{{ $doc->tahun_sk }}</td><td>{{ $doc->template?->name ?? '-' }}</td><td>{{ ['generated' => 'Generate', 'single' => 'Upload', 'batch' => 'Import'][$doc->source_type] ?? $doc->source_type }}</td><td><a class="skx-link" href="{{ route('foundation-sk.documents.download', $doc) }}" target="_blank">Unduh</a></td></tr>
            @empty
                <tr><td colspan="6"><div class="skx-empty">Belum ada dokumen SK.</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
