<x-filament-panels::page>
    <div class="sk-generate-page">
        <style>
            .sk-generate-page{display:grid;gap:1rem}.sk-generate-page .sk-panel{border:1px solid #e2e8f0;border-radius:1rem;background:#fff;box-shadow:0 4px 16px rgba(15,23,42,.06)}.sk-generate-page .sk-hero{padding:1.25rem 1.35rem;background:linear-gradient(135deg,#ecfdf5,#f8fafc 70%);border-color:#bbf7d0}.sk-generate-page .sk-hero h2{margin:0;color:#064e3b;font-size:1.15rem;font-weight:750}.sk-generate-page .sk-hero p{margin:.35rem 0 0;color:#64748b;font-size:.88rem}.sk-generate-page .sk-form-head{padding:1rem 1.25rem;border-bottom:1px solid #e2e8f0}.sk-generate-page .sk-form-head h3{margin:0;color:#0f172a;font-size:1rem;font-weight:700}.sk-generate-page .sk-form-head p{margin:.25rem 0 0;color:#64748b;font-size:.78rem}.sk-generate-page .sk-form{padding:1.25rem}.sk-generate-page .sk-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.sk-generate-page .sk-field label{display:block;margin-bottom:.35rem;color:#334155;font-size:.78rem;font-weight:700}.sk-generate-page .sk-field select{width:100%;min-height:2.6rem;border:1px solid #cbd5e1;border-radius:.6rem;background:#fff;padding:.5rem .65rem;color:#0f172a;font-size:.84rem}.sk-generate-page .sk-setting{margin-top:1rem;padding:.85rem 1rem;border:1px solid #bbf7d0;border-radius:.7rem;background:#f0fdf4;color:#166534;font-size:.82rem}.sk-generate-page .sk-actions{display:flex;justify-content:flex-end;margin-top:1.1rem}.sk-generate-page .sk-success{padding:1rem 1.25rem;border-color:#bbf7d0;background:#f0fdf4}.dark .sk-generate-page .sk-panel{border-color:#334155;background:#0f172a}.dark .sk-generate-page .sk-hero{background:linear-gradient(135deg,#064e3b,#0f172a);border-color:#166534}.dark .sk-generate-page .sk-hero h2{color:#d1fae5}.dark .sk-generate-page .sk-hero p,.dark .sk-generate-page .sk-form-head p{color:#94a3b8}.dark .sk-generate-page .sk-form-head{border-color:#334155}.dark .sk-generate-page .sk-form-head h3,.dark .sk-generate-page .sk-field label{color:#f8fafc}.dark .sk-generate-page .sk-field select{border-color:#475569;background:#1e293b;color:#f8fafc}.dark .sk-generate-page .sk-setting,.dark .sk-generate-page .sk-success{background:#052e16;border-color:#166534}@media(max-width:700px){.sk-generate-page .sk-fields{grid-template-columns:1fr}}
        </style>
        <div class="sk-panel sk-hero">
            <h2 class="text-lg font-semibold">Generate SK Yayasan</h2>
            <p class="mt-1">Pilih sekolah untuk membuat SK seluruh guru/pegawai aktif, atau pilih satu guru/pegawai. Nomor hanya dapat digunakan jika tersedia pada periode dan sasaran yang dipilih.</p>
        </div>

        <section class="sk-panel">
            <div class="sk-form-head"><h3>Parameter dokumen</h3><p>Nomor SK hanya dapat digunakan jika periode dan sasaran memiliki rentang nomor aktif.</p></div>
            <form wire:submit="generate" class="sk-form">
            <div class="sk-fields">
                <div><label class="fi-label">Periode SK Yayasan</label><select wire:model="periode" class="fi-input w-full" required><option value="">Pilih periode</option>@foreach($periodOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@error('periode')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Template SK</label><select wire:model="templateId" class="fi-input w-full" required><option value="">Pilih template</option>@foreach($templateOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('templateId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Sekolah</label><select wire:model="schoolId" class="fi-input w-full"><option value="">Pilih guru langsung / semua sesuai sasaran nomor</option>@foreach($schoolOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('schoolId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Guru/Pegawai</label><select wire:model="userId" class="fi-input w-full"><option value="">Semua guru/pegawai pada sekolah</option>@foreach($userOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('userId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
            </div>
            @if($selectedSetting)
                <div class="rounded-lg bg-gray-50 p-4 text-sm dark:bg-gray-800">Rentang nomor: <strong>{{ $selectedSetting->nomor_berikutnya }}</strong> sampai <strong>{{ $selectedSetting->nomor_akhir ?? 'tanpa batas' }}</strong>. Teks nomor: <strong>{{ $selectedSetting->nomor_text ?: '-' }}</strong>.</div>
            @endif
            <div class="flex justify-end"><x-filament::button type="submit">Generate dan Simpan PDF</x-filament::button></div>
        </form></section>

        @if($generated !== [])
            <div class="rounded-xl border border-success-200 bg-success-50 p-5 dark:border-success-800 dark:bg-success-950"><h3 class="font-semibold">SK berhasil dibuat</h3><ul class="mt-3 list-disc pl-5">@foreach($generated as $item)<li>{{ $item['name'] }} — <a class="underline" href="{{ $item['url'] }}" target="_blank">Download PDF</a></li>@endforeach</ul></div>
        @endif
    </div>
</x-filament-panels::page>
