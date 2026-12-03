<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-primary-200 bg-primary-50 p-5 text-sm text-gray-700 dark:border-primary-800 dark:bg-primary-950 dark:text-gray-200">
            <h2 class="text-lg font-semibold">Generate SK Yayasan</h2>
            <p class="mt-1">Pilih sekolah untuk membuat SK seluruh guru/pegawai aktif, atau pilih satu guru/pegawai. Nomor hanya dapat digunakan jika tersedia pada periode dan sasaran yang dipilih.</p>
        </div>

        <form wire:submit="generate" class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="grid gap-5 md:grid-cols-2">
                <div><label class="fi-label">Periode SK Yayasan</label><select wire:model="periode" class="fi-input w-full" required><option value="">Pilih periode</option>@foreach($periodOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@error('periode')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Template SK</label><select wire:model="templateId" class="fi-input w-full" required><option value="">Pilih template</option>@foreach($templateOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('templateId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Sekolah</label><select wire:model="schoolId" class="fi-input w-full"><option value="">Pilih guru langsung / semua sesuai sasaran nomor</option>@foreach($schoolOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('schoolId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="fi-label">Guru/Pegawai</label><select wire:model="userId" class="fi-input w-full"><option value="">Semua guru/pegawai pada sekolah</option>@foreach($userOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>@error('userId')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror</div>
            </div>
            @if($selectedSetting)
                <div class="rounded-lg bg-gray-50 p-4 text-sm dark:bg-gray-800">Rentang nomor: <strong>{{ $selectedSetting->nomor_berikutnya }}</strong> sampai <strong>{{ $selectedSetting->nomor_akhir ?? 'tanpa batas' }}</strong>. Teks nomor: <strong>{{ $selectedSetting->nomor_text ?: '-' }}</strong>.</div>
            @endif
            <div class="flex justify-end"><x-filament::button type="submit">Generate dan Simpan PDF</x-filament::button></div>
        </form>

        @if($generated !== [])
            <div class="rounded-xl border border-success-200 bg-success-50 p-5 dark:border-success-800 dark:bg-success-950"><h3 class="font-semibold">SK berhasil dibuat</h3><ul class="mt-3 list-disc pl-5">@foreach($generated as $item)<li>{{ $item['name'] }} — <a class="underline" href="{{ $item['url'] }}" target="_blank">Download PDF</a></li>@endforeach</ul></div>
        @endif
    </div>
</x-filament-panels::page>
