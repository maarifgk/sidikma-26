<?php

namespace App\Filament\Admin\Pages;

use App\Models\{EmployeeAssignment, FoundationSkBatch, FoundationSkDocument, FoundationSkDraft, FoundationSkTemplate, School};
use App\Services\FoundationSkBatchService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Satu halaman untuk seluruh alur: buat generate baru -> draft otomatis -> tinjau/ubah -> generate PDF.
 * Logika ada di FoundationSkBatchService; halaman ini hanya mengumpulkan input.
 */
class FoundationSkGenerate extends Page
{
    protected static ?string $slug = 'foundation-sk-generate';
    protected static ?string $title = 'Generate SK Yayasan';
    protected static bool $shouldRegisterNavigation = false;
    protected string $view = 'filament.admin.pages.foundation-sk-generate';

    #[Url(as: 'batch')]
    public ?int $batchId = null;

    // Form "Generate baru"
    public string $name = '';
    public ?int $templateId = null;
    public string $scope = FoundationSkBatch::SCOPE_PERIOD;
    public ?int $schoolId = null;
    public ?int $userId = null;
    public ?string $decreePeriod = null;
    public int $nomorAwal = 1;
    public int $digitNomor = 4;
    public string $nomorText = '';
    public string $tanggalSk = '';
    public string $berlakuMulai = '';
    public string $addSearch = '';
    public ?int $addUserId = null;
    public string $berlakuSampai = '';
    public string $signerName = '';
    public string $signerTitle = '';

    // Pengaturan batch yang sedang dibuka
    public array $batchForm = [];
    // Edit per draft: [draftId => [nomor_urut, tanggal_sk, signer_name, signer_title]]
    public array $edits = [];
    public bool $replaceExisting = false;

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->isAdminInduk() && auth()->user()->can('sk-yayasan.manage'));
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->tanggalSk = now()->format('Y-m-d');
        $requested = (int) request()->query('template');
        $this->templateId = FoundationSkTemplate::query()->where('is_active', true)->when($requested, fn ($q) => $q->whereKey($requested))->value('id')
            ?? FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->value('id');
        $this->applyTemplateSigner();

        if ($this->batchId) {
            FoundationSkBatch::query()->findOrFail($this->batchId);
            $this->loadBatch();
        }
    }

    public function updatedTemplateId(): void
    {
        $this->applyTemplateSigner();
    }

    public function updatedScope(): void
    {
        $this->userId = null;
    }

    public function updatedSchoolId(): void
    {
        $this->userId = null;
    }

    private function applyTemplateSigner(): void
    {
        $signature = FoundationSkTemplate::query()->find($this->templateId)?->builder_data['signature'] ?? [];
        $this->signerName = (string) ($signature['nama'] ?? '');
        $this->signerTitle = (string) ($signature['jabatan'] ?? '');
    }

    private function service(): FoundationSkBatchService
    {
        return app(FoundationSkBatchService::class);
    }

    protected function getViewData(): array
    {
        $batch = $this->batchId ? FoundationSkBatch::query()->with(['template', 'school'])->find($this->batchId) : null;
        $data = [
            'batch' => $batch,
            'templateOptions' => FoundationSkTemplate::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'schoolOptions' => School::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'periodOptions' => EmployeeAssignment::query()->whereNotNull('decree_period')->where('decree_period', '!=', '')->distinct()->orderBy('decree_period')->pluck('decree_period', 'decree_period'),
        ];

        if ($batch) {
            $drafts = $batch->drafts()->with(['user.employee.school', 'document'])->orderBy('nomor_urut')->orderBy('id')->get();
            $existing = FoundationSkDocument::query()
                ->whereIn('user_id', $drafts->pluck('user_id'))
                ->where('sk_template_id', $batch->sk_template_id)
                ->get(['user_id', 'tahun_sk'])
                ->map(fn ($d) => $d->user_id.'-'.$d->tahun_sk)->all();

            return $data + [
                'drafts' => $drafts,
                'candidates' => $this->service()->candidates($batch, $this->addSearch),
                'existingKeys' => $existing,
                'pending' => $drafts->where('status', FoundationSkDraft::STATUS_DRAFT)->count(),
                'done' => $drafts->where('status', FoundationSkDraft::STATUS_GENERATED)->count(),
            ];
        }

        $targets = $this->service()->targets($this->scope, $this->schoolId, $this->userId, $this->decreePeriod);

        return $data + [
            'userOptions' => $this->scope === FoundationSkBatch::SCOPE_USER ? $this->userOptions() : [],
            'targetCount' => $targets->count(),
            'targetNames' => $targets->take(5)->pluck('name')->all(),
            'lastUsed' => $this->service()->lastUsedNumber($this->nomorText),
            'batches' => FoundationSkBatch::query()->with('template')->withCount(['drafts', 'drafts as generated_count' => fn ($q) => $q->where('status', FoundationSkDraft::STATUS_GENERATED)])->latest()->limit(20)->get(),
        ];
    }

    private function userOptions(): array
    {
        return \App\Models\Employee::query()->with('school')->where('is_active', true)->whereNotNull('user_id')
            ->when($this->schoolId, fn ($q) => $q->where('school_id', $this->schoolId))
            ->orderBy('name')->limit(500)->get()
            ->mapWithKeys(fn ($e): array => [$e->user_id => $e->name.' — '.($e->school?->name ?? 'Tanpa sekolah')])->all();
    }

    private function loadBatch(): void
    {
        $batch = FoundationSkBatch::query()->with('drafts')->findOrFail($this->batchId);
        $this->batchForm = [
            'nomor_awal' => $batch->nomor_awal,
            'digit_nomor' => $batch->digit_nomor,
            'nomor_text' => (string) $batch->nomor_text,
            'tanggal_sk' => $batch->tanggal_sk->format('Y-m-d'),
            'berlaku_mulai' => $batch->berlaku_mulai?->format('Y-m-d') ?? '',
            'berlaku_sampai' => $batch->berlaku_sampai?->format('Y-m-d') ?? '',
            'signer_name' => (string) $batch->signer_name,
            'signer_title' => (string) $batch->signer_title,
        ];
        $this->edits = $batch->drafts->mapWithKeys(fn (FoundationSkDraft $d): array => [$d->id => [
            'nomor_urut' => $d->nomor_urut,
            'tanggal_sk' => $d->tanggal_sk->format('Y-m-d'),
            'berlaku_mulai' => $d->berlaku_mulai?->format('Y-m-d') ?? '',
            'berlaku_sampai' => $d->berlaku_sampai?->format('Y-m-d') ?? '',
            'signer_name' => (string) $d->signer_name,
            'signer_title' => (string) $d->signer_title,
        ]])->all();
    }

    public function createBatch(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'templateId' => ['required', 'integer', 'exists:foundation_sk_templates,id'],
            'scope' => ['required', 'in:user,school,period'],
            'nomorAwal' => ['required', 'integer', 'min:1'],
            'digitNomor' => ['required', 'integer', 'min:1', 'max:10'],
            'nomorText' => ['nullable', 'string', 'max:150'],
            'tanggalSk' => ['required', 'date'],
            'berlakuMulai' => ['nullable', 'date'],
            'berlakuSampai' => array_filter(['nullable', 'date', filled($this->berlakuMulai) ? 'after_or_equal:berlakuMulai' : null]),
            'signerName' => ['nullable', 'string', 'max:150'],
            'signerTitle' => ['nullable', 'string', 'max:150'],
        ], [], ['name' => 'nama generate', 'templateId' => 'template', 'nomorAwal' => 'nomor mulai', 'tanggalSk' => 'tanggal SK', 'berlakuMulai' => 'berlaku mulai', 'berlakuSampai' => 'berlaku sampai']);

        if ($this->scope === FoundationSkBatch::SCOPE_USER && ! $this->userId) { $this->addError('userId', 'Pilih guru/pegawai.'); return; }
        if ($this->scope === FoundationSkBatch::SCOPE_SCHOOL && ! $this->schoolId) { $this->addError('schoolId', 'Pilih sekolah.'); return; }
        if ($this->scope === FoundationSkBatch::SCOPE_PERIOD && blank($this->decreePeriod)) { $this->addError('decreePeriod', 'Pilih periode.'); return; }

        try {
            $batch = $this->service()->createBatch([
                'name' => $this->name,
                'sk_template_id' => $this->templateId,
                'scope' => $this->scope,
                'school_id' => $this->scope === FoundationSkBatch::SCOPE_USER ? null : $this->schoolId,
                'user_id' => $this->scope === FoundationSkBatch::SCOPE_USER ? $this->userId : null,
                'decree_period' => $this->scope === FoundationSkBatch::SCOPE_USER ? null : $this->decreePeriod,
                'nomor_awal' => $this->nomorAwal,
                'digit_nomor' => $this->digitNomor,
                'nomor_text' => trim($this->nomorText) ?: null,
                'tanggal_sk' => $this->tanggalSk,
                'berlaku_mulai' => $this->berlakuMulai ?: null,
                'berlaku_sampai' => $this->berlakuSampai ?: null,
                'signer_name' => trim($this->signerName) ?: null,
                'signer_title' => trim($this->signerTitle) ?: null,
            ], auth()->user());
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title('Draft belum dibuat')->body($e->getMessage())->send();
            return;
        }

        $this->batchId = $batch->id;
        $this->loadBatch();
        Notification::make()->success()->title('Draft dibuat. Tinjau sebelum generate PDF.')->send();
    }

    public function backToList(): void
    {
        $this->batchId = null;
        $this->edits = [];
        $this->batchForm = [];
    }

    public function openBatch(int $id): void
    {
        $this->batchId = FoundationSkBatch::query()->findOrFail($id)->id;
        $this->loadBatch();
    }

    public function saveBatch(bool $renumber = false): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'batchForm.nomor_awal' => ['required', 'integer', 'min:1'],
            'batchForm.digit_nomor' => ['required', 'integer', 'min:1', 'max:10'],
            'batchForm.nomor_text' => ['nullable', 'string', 'max:150'],
            'batchForm.tanggal_sk' => ['required', 'date'],
            'batchForm.berlaku_mulai' => ['nullable', 'date'],
            'batchForm.berlaku_sampai' => array_filter(['nullable', 'date', filled($this->batchForm['berlaku_mulai'] ?? null) ? 'after_or_equal:batchForm.berlaku_mulai' : null]),
            'batchForm.signer_name' => ['nullable', 'string', 'max:150'],
            'batchForm.signer_title' => ['nullable', 'string', 'max:150'],
        ]);

        $form = $this->batchForm;
        $this->service()->updateBatch(FoundationSkBatch::query()->findOrFail($this->batchId), [
            'nomor_awal' => (int) $form['nomor_awal'],
            'digit_nomor' => (int) $form['digit_nomor'],
            'nomor_text' => trim((string) $form['nomor_text']) ?: null,
            'tanggal_sk' => $form['tanggal_sk'],
            'berlaku_mulai' => $form['berlaku_mulai'] ?: null,
            'berlaku_sampai' => $form['berlaku_sampai'] ?: null,
            'signer_name' => trim((string) $form['signer_name']) ?: null,
            'signer_title' => trim((string) $form['signer_title']) ?: null,
        ], $renumber, auth()->user());

        $this->loadBatch();
        Notification::make()->success()->title($renumber ? 'Pengaturan diterapkan dan nomor disusun ulang.' : 'Pengaturan diterapkan ke semua draft.')->send();
    }

    public function saveDraft(int $draftId): void
    {
        abort_unless(static::canAccess(), 403);
        $draft = FoundationSkDraft::query()->where('batch_id', $this->batchId)->findOrFail($draftId);
        $this->validate([
            "edits.{$draftId}.nomor_urut" => ['required', 'integer', 'min:1'],
            "edits.{$draftId}.tanggal_sk" => ['required', 'date'],
            "edits.{$draftId}.berlaku_mulai" => ['nullable', 'date'],
            "edits.{$draftId}.berlaku_sampai" => array_filter(['nullable', 'date', filled($this->edits[$draftId]['berlaku_mulai'] ?? null) ? "after_or_equal:edits.{$draftId}.berlaku_mulai" : null]),
            "edits.{$draftId}.signer_name" => ['nullable', 'string', 'max:150'],
            "edits.{$draftId}.signer_title" => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $this->service()->updateDraft($draft, $this->edits[$draftId], auth()->user());
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function addDraft(): void
    {
        abort_unless(static::canAccess(), 403);
        $batch = FoundationSkBatch::query()->findOrFail($this->batchId);
        if (! $this->addUserId) {
            Notification::make()->warning()->title('Pilih guru/pegawai terlebih dahulu.')->send();
            return;
        }
        try {
            $draft = $this->service()->addDraft($batch, (int) $this->addUserId, auth()->user());
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            return;
        }
        $this->addUserId = null;
        $this->addSearch = '';
        Notification::make()->success()->title('Draft ditambahkan: '.$draft->user?->name)->send();
    }

    public function deleteDraft(int $draftId): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $this->service()->deleteDraft(FoundationSkDraft::query()->where('batch_id', $this->batchId)->findOrFail($draftId), auth()->user());
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            return;
        }
        unset($this->edits[$draftId]);
    }

    public function deleteBatch(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $this->service()->deleteBatch(FoundationSkBatch::query()->findOrFail($this->batchId), auth()->user());
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            return;
        }
        $this->backToList();
        Notification::make()->success()->title('Generate dihapus.')->send();
    }

    public function generatePdf(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $result = $this->service()->generate(FoundationSkBatch::query()->findOrFail($this->batchId), auth()->user(), $this->replaceExisting);
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title('PDF belum dibuat')->body($e->getMessage())->persistent()->send();
            return;
        }

        $this->loadBatch();
        $message = $result['created'].' SK berhasil dibuat.';
        if ($result['skipped'] !== []) $message .= ' '.count($result['skipped']).' dilewati karena sudah punya SK (nyalakan "Ganti SK yang sudah ada" untuk membuat ulang).';
        Notification::make()->success()->title($message)->send();
    }
}
