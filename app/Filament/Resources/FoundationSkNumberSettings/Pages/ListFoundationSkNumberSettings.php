<?php

namespace App\Filament\Resources\FoundationSkNumberSettings\Pages;

use App\Filament\Resources\FoundationSkNumberSettings\FoundationSkNumberSettingResource;
use App\Filament\Resources\FoundationSkTemplates\FoundationSkTemplateResource;
use App\Models\FoundationSkNumberSetting;
use App\Models\Employee;
use App\Models\School;
use Filament\Actions\Action;
use Filament\Forms\Components\{TextInput,Toggle};
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListFoundationSkNumberSettings extends ListRecords
{
    protected static string $resource = FoundationSkNumberSettingResource::class;
    protected string $view = 'filament.admin.pages.foundation-sk-number-settings';

    public array $settings = [];
    public array $schoolOptions = [];
    public array $userOptions = [];

    public function mount(): void
    {
        parent::mount();
        $year = now()->year;
        $periods = FoundationSkNumberSetting::query()->pluck('periode')->all();
        $periods = collect(array_merge($periods, ["{$year}/Januari", "{$year}/Juli"]))
            ->filter()->unique()->values();
        $existing = FoundationSkNumberSetting::query()->get()->keyBy('periode');
        $this->settings = $periods->map(function (string $periode) use ($existing): array {
            $setting = $existing->get($periode);
            return [
                'id' => $setting?->getKey(),
                'periode' => $periode,
                'nomor_pattern' => $setting?->nomor_pattern ?? '',
                'digit_nomor' => $setting?->digit_nomor ?? 4,
                'nomor_awal' => $setting?->nomor_awal ?? 1,
                'nomor_akhir' => $setting?->nomor_akhir,
                'nomor_berikutnya' => $setting?->nomor_berikutnya ?? 1,
                'nomor_text' => $setting?->nomor_text ?? '',
                'school_ids' => array_map('intval', $setting?->school_ids ?? []),
                'user_ids' => array_map('intval', $setting?->user_ids ?? []),
                'is_active' => (bool) ($setting?->is_active ?? false),
            ];
        })->values()->all();
        $this->schoolOptions = School::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
        $this->userOptions = Employee::query()->with('user', 'school')->where('is_active', true)->whereNotNull('user_id')->orderBy('name')->get()->mapWithKeys(fn (Employee $employee): array => [$employee->user_id => $employee->name.' — '.($employee->school?->name ?? 'Tanpa sekolah')])->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createPeriod')
                ->label('Create Periode SK Yayasan')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->isAdminInduk() && auth()->user()?->can('sk-yayasan.manage'))
                ->modalHeading('Create Periode SK Yayasan')
                ->modalDescription('Buat rentang nomor baru. Batas akhir akan dihitung dari jumlah guru/pegawai aktif pada periode tersebut.')
                ->form([
                    TextInput::make('periode')->label('Nama periode')->placeholder('Contoh: 2026/Januari')->required()->maxLength(50),
                    TextInput::make('nomor_awal')->label('Nomor mulai')->numeric()->minValue(1)->default(1)->required(),
                    TextInput::make('nomor_text')->label('Teks setelah nomor urut')->placeholder('Contoh: SK.LPM.GK/VII/2026')->helperText('Hasil nomor: 00001/SK.LPM.GK/VII/2026')->required()->maxLength(100),
                    TextInput::make('digit_nomor')->label('Jumlah digit nomor')->numeric()->minValue(1)->maxValue(10)->default(5)->required(),
                    Toggle::make('is_active')->label('Aktifkan periode')->default(true),
                ])
                ->action(function (array $data): void {
                    $this->createPeriod($data);
                })
                ->successNotificationTitle('Periode SK Yayasan berhasil dibuat'),
            Action::make('back')->label('Kembali ke Template')
                ->url(fn (): string => FoundationSkTemplateResource::getUrl('index', panel: 'admin', isAbsolute: false)),
            Action::make('placeholders')->label('Placeholder Nomor')->extraAttributes(['x-on:click' => "document.getElementById('number-placeholders')?.scrollIntoView({behavior:'smooth'})"]),
        ];
    }

    public function createPeriod(array $data): void
    {
        abort_unless(auth()->user()?->isAdminInduk() && auth()->user()?->can('sk-yayasan.manage'), 403);

        $periode = trim((string) $data['periode']);
        abort_if(FoundationSkNumberSetting::query()->where('periode', $periode)->exists(), 422, 'Periode tersebut sudah tersedia.');

        $count = Employee::query()
            ->where('is_active', true)
            ->whereHas('currentAssignment', fn ($query) => $query
                ->where('decree_period', $periode)
                ->where('status', 'active'))
            ->count();
        $start = (int) $data['nomor_awal'];
        $end = $start + max($count, 1) - 1;
        $text = trim((string) $data['nomor_text']);

        FoundationSkNumberSetting::query()->create([
            'periode' => $periode,
            'nomor_pattern' => '{{nomor_urut}}/'.$text,
            'nomor_awal' => $start,
            'nomor_akhir' => $end,
            'nomor_berikutnya' => $start,
            'digit_nomor' => (int) $data['digit_nomor'],
            'nomor_text' => $text,
            'school_ids' => [],
            'user_ids' => [],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        $this->mount();
    }

    public function saveSettings(): void
    {
        abort_unless(auth()->user()?->isAdminInduk() && auth()->user()?->can('sk-yayasan.manage'), 403);

        $this->validate([
            'settings' => ['required', 'array'],
            'settings.*.periode' => ['required', 'string', 'max:20'],
            'settings.*.nomor_pattern' => ['nullable', 'string'],
            'settings.*.digit_nomor' => ['required', 'integer', 'min:1', 'max:10'],
            'settings.*.nomor_awal' => ['required', 'integer', 'min:1'],
            'settings.*.nomor_akhir' => ['nullable', 'integer', 'gte:settings.*.nomor_awal'],
            'settings.*.nomor_berikutnya' => ['required', 'integer', 'min:1'],
            'settings.*.nomor_text' => ['nullable', 'string', 'max:100'],
            'settings.*.school_ids' => ['array'],
            'settings.*.school_ids.*' => ['integer'],
            'settings.*.user_ids' => ['array'],
            'settings.*.user_ids.*' => ['integer'],
            'settings.*.is_active' => ['boolean'],
        ]);

        $periods = collect($this->settings)->pluck('periode');
        if ($periods->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['settings' => 'Periode tidak boleh duplikat.']);
        }
        foreach ($this->settings as $index => $row) {
            if ((int) $row['nomor_berikutnya'] < (int) $row['nomor_awal']) {
                throw ValidationException::withMessages(["settings.{$index}.nomor_berikutnya" => 'Nomor berikutnya tidak boleh lebih kecil dari nomor awal.']);
            }
            if (filled($row['nomor_akhir']) && (int) $row['nomor_akhir'] < (int) $row['nomor_awal']) {
                throw ValidationException::withMessages(["settings.{$index}.nomor_akhir" => 'Nomor akhir tidak boleh lebih kecil dari nomor mulai.']);
            }
            if (filled($row['nomor_akhir']) && (int) $row['nomor_berikutnya'] > (int) $row['nomor_akhir']) {
                throw ValidationException::withMessages(["settings.{$index}.nomor_berikutnya" => 'Nomor berikutnya sudah melewati nomor akhir.']);
            }
        }

        DB::transaction(function (): void {
            foreach ($this->settings as $row) {
                $row['nomor_text'] = trim((string) ($row['nomor_text'] ?? ''));
                $row['nomor_pattern'] = '{{nomor_urut}}/'.ltrim($row['nomor_text'], '/');
                FoundationSkNumberSetting::query()->updateOrCreate(
                    isset($row['id']) ? ['id' => $row['id']] : ['periode' => $row['periode']],
                    collect($row)->except('id')->all(),
                );
            }
        });

        Notification::make()->success()->title('Pengaturan berhasil disimpan.')->send();
        $this->mount();
    }

    public function getSubheading(): ?string
    {
        return 'Atur format dan urutan nomor SK per periode. Placeholder nomor tersedia pada setiap pengaturan.';
    }

    public function getTitle(): string
    {
        return 'Pengaturan SK Yayasan';
    }
}
