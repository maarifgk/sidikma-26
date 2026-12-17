<?php

namespace App\Filament\Admin\Pages;

use App\Models\{Employee, FoundationSkDocument, FoundationSkNumberSetting, FoundationSkTemplate, School};
use App\Services\FoundationSkGenerationService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/**
 * Halaman tunggal untuk membuat SK Yayasan (satu guru, satu sekolah, atau lebih).
 * Seluruh proses ada di FoundationSkGenerationService; halaman ini hanya memilih sasaran.
 */
class FoundationSkGenerate extends Page
{
    protected static ?string $slug = 'foundation-sk-generate';
    protected static ?string $title = 'Generate SK Yayasan';
    protected static bool $shouldRegisterNavigation = false;
    protected string $view = 'filament.admin.pages.foundation-sk-generate';

    public string $periode = '';
    public ?int $templateId = null;
    public ?int $schoolId = null;
    public ?int $userId = null;
    public bool $replaceExisting = false;
    /** @var list<array{name:string,url:string}> */
    public array $generated = [];
    /** @var list<string> */
    public array $skippedNames = [];

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->isAdminInduk() && auth()->user()->can('sk-yayasan.manage'));
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->periode = (string) FoundationSkNumberSetting::query()->where('is_active', true)->orderByDesc('created_at')->value('periode');
        $requested = (int) request()->query('template');
        $this->templateId = FoundationSkTemplate::query()->where('is_active', true)->when($requested, fn ($q) => $q->whereKey($requested))->orderBy('name')->value('id')
            ?? FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->value('id');
    }

    public function updatedSchoolId(): void
    {
        $this->userId = null;
    }

    protected function getViewData(): array
    {
        $setting = $this->selectedSetting();
        $targets = $this->targets($setting);
        $existing = $this->existingCount($targets);

        return [
            'periodOptions' => FoundationSkNumberSetting::query()->where('is_active', true)->orderByDesc('created_at')->pluck('periode', 'periode'),
            'templateOptions' => FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'schoolOptions' => School::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'userOptions' => $this->userOptions(),
            'selectedSetting' => $setting,
            'targetCount' => $targets->count(),
            'existingCount' => $existing,
            'newCount' => $this->replaceExisting ? $targets->count() : $targets->count() - $existing,
            'remainingNumbers' => $setting && $setting->nomor_akhir !== null ? max(0, $setting->nomor_akhir - max($setting->nomor_awal, $setting->nomor_berikutnya) + 1) : null,
            'history' => FoundationSkDocument::query()
                ->with(['user.employee.school', 'template'])
                ->where('source_type', 'generated')
                ->latest('created_at')
                ->limit(50)
                ->get(),
        ];
    }

    public function generate(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'periode' => ['required', 'string', 'exists:foundation_sk_number_settings,periode'],
            'templateId' => ['required', 'integer', 'exists:foundation_sk_templates,id'],
            'schoolId' => ['nullable', 'integer', 'exists:schools,id'],
            'userId' => ['nullable', 'integer', 'exists:users,id'],
        ], [], ['periode' => 'periode', 'templateId' => 'template']);

        if ($this->schoolId === null && $this->userId === null) {
            $this->addError('schoolId', 'Pilih sekolah atau satu guru/pegawai yang akan dibuatkan SK.');
            return;
        }

        $setting = $this->selectedSetting();
        $employees = $this->targets($setting);
        if ($employees->isEmpty()) {
            $this->addError('userId', 'Tidak ada guru/pegawai aktif yang sesuai pilihan dan sasaran nomor periode ini.');
            return;
        }

        $template = FoundationSkTemplate::query()->where('is_active', true)->findOrFail($this->templateId);

        try {
            $result = app(FoundationSkGenerationService::class)->generate($template, $employees->pluck('user')->all(), $this->periode, auth()->user(), $this->replaceExisting);
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title('SK belum dibuat')->body($e->getMessage())->persistent()->send();
            return;
        }

        $this->generated = collect($result['created'])->map(fn (FoundationSkDocument $doc): array => [
            'name' => $doc->user?->name ?? '-',
            'url' => route('foundation-sk.documents.download', $doc),
        ])->all();
        $this->skippedNames = collect($result['skipped'])->map(fn ($user): string => $user->name)->all();

        $message = count($this->generated).' SK berhasil dibuat.'.($this->skippedNames !== [] ? ' '.count($this->skippedNames).' dilewati karena sudah ada.' : '');
        Notification::make()->success()->title($message)->send();
    }

    private function selectedSetting(): ?FoundationSkNumberSetting
    {
        return filled($this->periode)
            ? FoundationSkNumberSetting::query()->where('periode', $this->periode)->where('is_active', true)->first()
            : null;
    }

    /** @return Collection<int, Employee> guru/pegawai aktif sesuai pilihan dan sasaran nomor periode. */
    private function targets(?FoundationSkNumberSetting $setting): Collection
    {
        if ($this->schoolId === null && $this->userId === null) return collect();

        return Employee::query()
            ->with(['user.employee', 'school'])
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->when($this->schoolId !== null, fn ($query) => $query->where('school_id', $this->schoolId))
            ->when($this->userId !== null, fn ($query) => $query->where('user_id', $this->userId))
            ->orderBy('name')
            ->get()
            ->filter(fn (Employee $employee): bool => $employee->user !== null && ($setting === null || $setting->allowsUser($employee->user)))
            ->values();
    }

    private function existingCount(Collection $targets): int
    {
        if ($targets->isEmpty() || ! $this->templateId || blank($this->periode)) return 0;

        return FoundationSkDocument::query()
            ->whereIn('user_id', $targets->pluck('user_id'))
            ->where('tahun_sk', FoundationSkGenerationService::yearFromPeriod($this->periode))
            ->where('sk_template_id', $this->templateId)
            ->count();
    }

    private function userOptions(): array
    {
        return Employee::query()->with('school')->where('is_active', true)->whereNotNull('user_id')
            ->when($this->schoolId !== null, fn ($query) => $query->where('school_id', $this->schoolId))
            ->orderBy('name')->get()
            ->mapWithKeys(fn (Employee $employee): array => [$employee->user_id => $employee->name.' — '.($employee->school?->name ?? 'Tanpa sekolah')])
            ->all();
    }
}
