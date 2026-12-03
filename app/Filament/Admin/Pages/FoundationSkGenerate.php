<?php

namespace App\Filament\Admin\Pages;

use App\Models\{Employee, FoundationSkDocument, FoundationSkNumberSetting, FoundationSkTemplate, School, User};
use App\Services\{FoundationSkDocumentService, FoundationSkPdfService, FoundationSkNumberService};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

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
    public array $generated = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdminInduk() && auth()->user()->can('sk-yayasan.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->periode = (string) FoundationSkNumberSetting::query()->where('is_active', true)->orderBy('periode')->value('periode');
        $this->templateId = FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->value('id');
    }

    protected function getViewData(): array
    {
        return [
            'periodOptions' => FoundationSkNumberSetting::query()->where('is_active', true)->orderBy('periode')->pluck('periode', 'periode'),
            'templateOptions' => FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'schoolOptions' => School::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'userOptions' => $this->userOptions(),
            'selectedSetting' => $this->selectedSetting(),
            'history' => FoundationSkDocument::query()
                ->with(['user.employee.school', 'template'])
                ->where('source_type', 'generated')
                ->latest('created_at')
                ->limit(200)
                ->get(),
        ];
    }

    public function generate(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'periode' => ['required', 'string', 'exists:foundation_sk_number_settings,periode'],
            'templateId' => ['required', 'integer', 'exists:foundation_sk_templates,id'],
            'schoolId' => ['nullable', 'integer'],
            'userId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if ($this->schoolId === null && $this->userId === null) {
            throw ValidationException::withMessages(['schoolId' => 'Pilih sekolah atau guru/pegawai yang akan dibuatkan SK.']);
        }

        $setting = $this->selectedSetting();
        abort_unless($setting !== null, 422, 'Pengaturan nomor SK untuk periode tersebut belum aktif.');
        $template = FoundationSkTemplate::query()->where('is_active', true)->findOrFail($this->templateId);
        $employees = Employee::query()
            ->with(['user', 'school'])
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->when($this->schoolId !== null, fn ($query) => $query->where('school_id', $this->schoolId))
            ->when($this->userId !== null, fn ($query) => $query->where('user_id', $this->userId))
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            throw ValidationException::withMessages(['userId' => 'Tidak ada guru/pegawai aktif yang sesuai pilihan.']);
        }

        foreach ($employees as $employee) {
            if (! $setting->allowsUser($employee->user)) {
                throw ValidationException::withMessages(['schoolId' => "Nomor SK periode {$this->periode} tidak ditujukan untuk {$employee->name}."]); 
            }
            if (! $setting->hasAvailableNumber()) {
                throw ValidationException::withMessages(['periode' => "Rentang nomor SK periode {$this->periode} sudah habis."]); 
            }
            if (FoundationSkDocument::query()->where([
                'user_id' => $employee->user_id,
                'tahun_sk' => $this->yearFromPeriod(),
                'sk_template_id' => $template->id,
            ])->exists()) {
                throw ValidationException::withMessages(['userId' => "SK untuk {$employee->name} pada template dan tahun ini sudah tersedia."]); 
            }
        }

        $this->generated = [];
        foreach ($employees as $employee) {
            $pdf = app(FoundationSkPdfService::class)->generateOne($template, $employee->user, $this->periode, app(FoundationSkNumberService::class), [
                'tanggal_penetapan' => now()->format('d-m-Y'),
            ]);
            $tmp = tempnam(sys_get_temp_dir(), 'foundation-sk-');
            file_put_contents($tmp, $pdf);
            try {
                $document = app(FoundationSkDocumentService::class)->store(
                    $employee->user,
                    $this->yearFromPeriod(),
                    $template->id,
                    new UploadedFile($tmp, 'SK-'.$employee->employee_code.'.pdf', 'application/pdf', null, true),
                    auth()->user(),
                    'generated',
                    'generated',
                    'sk_yayasan/generated',
                );
                $this->generated[] = ['name' => $employee->name, 'url' => route('foundation-sk.documents.download', $document)];
            } finally {
                @unlink($tmp);
            }
        }

        Notification::make()->success()->title(count($this->generated).' SK Yayasan berhasil dibuat.')->send();
    }

    private function selectedSetting(): ?FoundationSkNumberSetting
    {
        return filled($this->periode)
            ? FoundationSkNumberSetting::query()->where('periode', $this->periode)->where('is_active', true)->first()
            : null;
    }

    private function yearFromPeriod(): int
    {
        preg_match('/(19|20)\d{2}/', $this->periode, $match);
        return (int) ($match[0] ?? now()->year);
    }

    private function userOptions(): array
    {
        return Employee::query()->with('school')->where('is_active', true)->whereNotNull('user_id')->when($this->schoolId !== null, fn ($query) => $query->where('school_id', $this->schoolId))->orderBy('name')->get()->mapWithKeys(fn (Employee $employee): array => [$employee->user_id => $employee->name.' — '.($employee->school?->name ?? 'Tanpa sekolah')])->all();
    }
}
