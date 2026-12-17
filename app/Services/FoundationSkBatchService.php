<?php

namespace App\Services;

use App\Models\{Employee, FoundationSkBatch, FoundationSkDocument, FoundationSkDraft, User};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Storage};

/**
 * Alur generate SK Yayasan: buat batch -> draft otomatis -> tinjau/ubah -> generate PDF.
 *
 * Nomor di draft hanyalah pratinjau. Nomor baru "dikunci" saat PDF digenerate:
 * seluruh batch diproses dalam satu transaksi, dan nomor yang bentrok menggagalkan semuanya.
 */
class FoundationSkBatchService
{
    public function __construct(private FoundationSkPdfService $pdf, private FoundationSkDocumentService $documents) {}

    public static function authorize(User $actor): void
    {
        abort_unless($actor->isAdminInduk() && $actor->can('sk-yayasan.manage'), 403);
    }

    /** Guru/pegawai aktif (punya akun) sesuai sasaran. */
    public function targets(string $scope, ?int $schoolId, ?int $userId, ?string $decreePeriod): Collection
    {
        if ($scope === FoundationSkBatch::SCOPE_USER && ! $userId) return collect();
        if ($scope === FoundationSkBatch::SCOPE_SCHOOL && ! $schoolId) return collect();
        if ($scope === FoundationSkBatch::SCOPE_PERIOD && blank($decreePeriod)) return collect();

        return Employee::query()
            ->with(['user', 'school'])
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->when($scope === FoundationSkBatch::SCOPE_USER, fn ($q) => $q->where('user_id', $userId))
            ->when($scope !== FoundationSkBatch::SCOPE_USER && $schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->when($scope !== FoundationSkBatch::SCOPE_USER && filled($decreePeriod), fn ($q) => $q->whereHas('currentAssignment', fn ($a) => $a->where('decree_period', $decreePeriod)))
            ->orderBy('school_id')->orderBy('name')
            ->get()
            ->filter(fn (Employee $employee): bool => $employee->user !== null)
            ->values();
    }

    /** Teks nomor dengan {{tahun}} dan {{bulan_romawi}} diganti dari tanggal SK. */
    public static function resolveText(?string $text, Carbon $date): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

        return trim((string) preg_replace(['/\{\{\s*tahun\s*\}\}/i', '/\{\{\s*bulan_romawi\s*\}\}/i'], [(string) $date->year, $romans[$date->month]], trim((string) $text)));
    }

    /** Format nomor: 0001/teks. */
    public static function formatNumber(int $urut, int $digit, ?string $text, Carbon $date): string
    {
        $text = self::resolveText($text, $date);
        $number = str_pad((string) $urut, max(1, $digit), '0', STR_PAD_LEFT);

        return $text === '' ? $number : $number.'/'.ltrim($text, '/');
    }

    /** Tahun pelajaran dari tanggal: Juli-Desember = tahun/tahun+1, Januari-Juni = tahun-1/tahun. */
    public static function schoolYear(Carbon $date): string
    {
        return $date->month >= 7 ? $date->year.'/'.($date->year + 1) : ($date->year - 1).'/'.$date->year;
    }

    /** Nomor urut terakhir yang sudah dipakai pada teks nomor yang sama (untuk petunjuk nomor mulai). */
    public function lastUsedNumber(?string $nomorText): ?int
    {
        return FoundationSkDraft::query()
            ->where('status', FoundationSkDraft::STATUS_GENERATED)
            ->whereHas('batch', fn ($q) => $q->where('nomor_text', $nomorText))
            ->max('nomor_urut');
    }

    /**
     * @param  array{name:string,sk_template_id:int,scope:string,school_id:?int,user_id:?int,decree_period:?string,nomor_awal:int,digit_nomor:int,nomor_text:?string,tanggal_sk:string,signer_name:?string,signer_title:?string}  $data
     */
    public function createBatch(array $data, User $actor): FoundationSkBatch
    {
        self::authorize($actor);

        $employees = $this->targets($data['scope'], $data['school_id'] ?? null, $data['user_id'] ?? null, $data['decree_period'] ?? null);
        if ($employees->isEmpty()) throw new \RuntimeException('Tidak ada guru/pegawai aktif yang sesuai dengan sasaran yang dipilih.');

        return DB::transaction(function () use ($data, $employees, $actor): FoundationSkBatch {
            $batch = FoundationSkBatch::create($data + ['status' => 'draft', 'created_by' => $actor->id]);
            $this->createDrafts($batch, $employees->pluck('user')->all());

            return $batch;
        });
    }

    /** @param list<User> $users */
    private function createDrafts(FoundationSkBatch $batch, array $users): void
    {
        foreach (array_values($users) as $i => $user) {
            $urut = $batch->nomor_awal + $i;
            FoundationSkDraft::create([
                'batch_id' => $batch->id,
                'user_id' => $user->id,
                'nomor_urut' => $urut,
                'nomor_sk' => self::formatNumber($urut, $batch->digit_nomor, $batch->nomor_text, $batch->tanggal_sk),
                'tanggal_sk' => $batch->tanggal_sk,
                'berlaku_mulai' => $batch->berlaku_mulai,
                'berlaku_sampai' => $batch->berlaku_sampai,
                'signer_name' => $batch->signer_name,
                'signer_title' => $batch->signer_title,
                'status' => FoundationSkDraft::STATUS_DRAFT,
            ]);
        }
    }

    /**
     * Simpan pengaturan batch lalu terapkan tanggal & penandatangan ke semua draft yang belum digenerate.
     * Jika $renumber, nomor disusun ulang berurutan dari nomor_awal.
     */
    public function updateBatch(FoundationSkBatch $batch, array $data, bool $renumber, User $actor): void
    {
        self::authorize($actor);
        DB::transaction(function () use ($batch, $data, $renumber): void {
            $batch->update($data);
            $batch->refresh();
            $drafts = $batch->drafts()->where('status', FoundationSkDraft::STATUS_DRAFT)->orderBy('nomor_urut')->orderBy('id')->get();
            foreach ($drafts as $i => $draft) {
                $urut = $renumber ? $batch->nomor_awal + $i : $draft->nomor_urut;
                $draft->update([
                    'nomor_urut' => $urut,
                    'nomor_sk' => self::formatNumber($urut, $batch->digit_nomor, $batch->nomor_text, $batch->tanggal_sk),
                    'tanggal_sk' => $batch->tanggal_sk,
                    'berlaku_mulai' => $batch->berlaku_mulai,
                    'berlaku_sampai' => $batch->berlaku_sampai,
                    'signer_name' => $batch->signer_name,
                    'signer_title' => $batch->signer_title,
                ]);
            }
        });
    }

    public function updateDraft(FoundationSkDraft $draft, array $data, User $actor): void
    {
        self::authorize($actor);
        if ($draft->isGenerated()) throw new \RuntimeException('Draft yang sudah digenerate tidak dapat diubah.');

        $batch = $draft->batch;
        $date = Carbon::parse($data['tanggal_sk']);
        $draft->update([
            'nomor_urut' => (int) $data['nomor_urut'],
            'nomor_sk' => self::formatNumber((int) $data['nomor_urut'], $batch->digit_nomor, $batch->nomor_text, $date),
            'tanggal_sk' => $date,
            'berlaku_mulai' => filled($data['berlaku_mulai'] ?? null) ? Carbon::parse($data['berlaku_mulai']) : null,
            'berlaku_sampai' => filled($data['berlaku_sampai'] ?? null) ? Carbon::parse($data['berlaku_sampai']) : null,
            'signer_name' => $data['signer_name'] ?? null,
            'signer_title' => $data['signer_title'] ?? null,
        ]);
    }

    /** Guru aktif yang belum ada di batch ini (untuk menambah draft manual). */
    public function candidates(FoundationSkBatch $batch, string $search = '', int $limit = 50): Collection
    {
        $taken = $batch->drafts()->pluck('user_id');

        return Employee::query()
            ->with(['user', 'school'])
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', $taken)
            ->when(trim($search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.trim($search).'%')->orWhere('nuptk', 'like', '%'.trim($search).'%')))
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->filter(fn (Employee $e): bool => $e->user !== null)
            ->values();
    }

    /** Menambah satu guru ke batch sebagai draft baru; nomor urut = nomor tertinggi di batch + 1. */
    public function addDraft(FoundationSkBatch $batch, int $userId, User $actor): FoundationSkDraft
    {
        self::authorize($actor);

        return DB::transaction(function () use ($batch, $userId): FoundationSkDraft {
            $employee = Employee::query()->where('is_active', true)->where('user_id', $userId)->first();
            if (! $employee || ! $employee->user) throw new \RuntimeException('Guru/pegawai aktif tidak ditemukan.');
            if ($batch->drafts()->where('user_id', $userId)->exists()) throw new \RuntimeException('Guru ini sudah ada di daftar draft.');

            $urut = max((int) $batch->drafts()->max('nomor_urut') + 1, (int) $batch->nomor_awal);

            return FoundationSkDraft::create([
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'nomor_urut' => $urut,
                'nomor_sk' => self::formatNumber($urut, $batch->digit_nomor, $batch->nomor_text, $batch->tanggal_sk),
                'tanggal_sk' => $batch->tanggal_sk,
                'berlaku_mulai' => $batch->berlaku_mulai,
                'berlaku_sampai' => $batch->berlaku_sampai,
                'signer_name' => $batch->signer_name,
                'signer_title' => $batch->signer_title,
                'status' => FoundationSkDraft::STATUS_DRAFT,
            ]);
        });
    }

    public function deleteDraft(FoundationSkDraft $draft, User $actor): void
    {
        self::authorize($actor);
        if ($draft->isGenerated()) throw new \RuntimeException('Draft yang sudah digenerate tidak dapat dihapus.');
        $draft->delete();
    }

    public function deleteBatch(FoundationSkBatch $batch, User $actor): void
    {
        self::authorize($actor);
        if ($batch->drafts()->where('status', FoundationSkDraft::STATUS_GENERATED)->exists()) {
            throw new \RuntimeException('Batch yang sudah memiliki SK hasil generate tidak dapat dihapus.');
        }
        DB::transaction(function () use ($batch): void {
            $batch->drafts()->delete();
            $batch->delete();
        });
    }

    /** Nilai yang dikirim ke renderer PDF untuk satu draft (dipakai preview dan generate). */
    public function renderValues(FoundationSkDraft $draft): array
    {
        $date = $draft->tanggal_sk;
        $long = $date->copy()->locale('id')->translatedFormat('j F Y');

        return [
            'periode' => $draft->batch->decree_period ?: (string) $date->year,
            'periode_sk' => trim($draft->batch->decree_period.' '.$date->year),
            'tahun' => $date->year,
            'nomor_sk' => (string) $draft->nomor_sk,
            'nomor_urut' => str_pad((string) $draft->nomor_urut, max(1, (int) $draft->batch->digit_nomor), '0', STR_PAD_LEFT),
            'nomor_teks' => self::resolveText($draft->batch->nomor_text, $date),
            'tahun_pelajaran' => self::schoolYear($date),
            'berlaku_mulai' => $draft->berlaku_mulai?->toDateString(),
            'berlaku_sampai' => $draft->berlaku_sampai?->toDateString(),
            'teks_nomor_sk' => (string) $draft->batch->nomor_text,
            'tanggal_penetapan' => $long,
            'tanggal_sk' => $long,
            'signature_override' => [
                'nama' => $draft->signer_name,
                'jabatan' => $draft->signer_title,
                'tanggal_penetapan' => $long,
            ],
        ];
    }

    public function previewPdf(FoundationSkDraft $draft): string
    {
        $draft->loadMissing(['batch.template', 'user.employee']);

        return $this->pdf->pdf($draft->batch->template, $draft->user, $this->renderValues($draft));
    }

    /**
     * Generate PDF seluruh draft yang belum digenerate. Semua-atau-tidak-sama-sekali.
     *
     * @return array{created:int, skipped:list<string>}
     *
     * @throws \RuntimeException pesan siap tampil ke admin
     */
    public function generate(FoundationSkBatch $batch, User $actor, bool $replaceExisting = false): array
    {
        self::authorize($actor);
        $batch->loadMissing('template');
        if (! $batch->template?->is_active) throw new \RuntimeException('Template SK tidak aktif.');

        $drafts = $batch->drafts()->with(['user.employee', 'batch.template'])->where('status', FoundationSkDraft::STATUS_DRAFT)->orderBy('nomor_urut')->orderBy('id')->get();
        if ($drafts->isEmpty()) throw new \RuntimeException('Tidak ada draft yang perlu digenerate.');

        $duplicates = $drafts->groupBy('nomor_urut')->filter(fn ($group) => $group->count() > 1)->keys();
        if ($duplicates->isNotEmpty()) throw new \RuntimeException('Nomor urut ganda dalam batch: '.$duplicates->implode(', ').'. Ubah nomor draft terlebih dahulu.');

        $createdPaths = [];
        $oldPaths = [];
        $skipped = [];
        try {
            $created = DB::transaction(function () use ($drafts, $batch, $actor, $replaceExisting, &$createdPaths, &$oldPaths, &$skipped): int {
                $count = 0;
                foreach ($drafts as $draft) {
                    $year = $draft->tanggal_sk->year;
                    $existing = FoundationSkDocument::query()->where(['user_id' => $draft->user_id, 'tahun_sk' => $year, 'sk_template_id' => $batch->sk_template_id])->first();
                    if ($existing && ! $replaceExisting) { $skipped[] = $draft->user->name; continue; }

                    $number = self::formatNumber($draft->nomor_urut, $batch->digit_nomor, $batch->nomor_text, $draft->tanggal_sk);
                    $taken = FoundationSkDocument::query()->where('nomor_sk', $number)->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists();
                    if ($taken) throw new \RuntimeException("Nomor {$number} sudah dipakai SK lain. Ubah nomor mulai atau nomor draft {$draft->user->name}.");

                    $draft->nomor_sk = $number;
                    $binary = $this->pdf->pdf($batch->template, $draft->user, $this->renderValues($draft));
                    [$doc, $old, $path] = $this->documents->storeContents($draft->user, $year, $batch->sk_template_id, $binary, $actor, 'SK-'.$draft->user->name.'.pdf', nomorSk: $number);
                    $createdPaths[] = $path;
                    if ($old) $oldPaths[] = $old;
                    $draft->update(['nomor_sk' => $number, 'status' => FoundationSkDraft::STATUS_GENERATED, 'document_id' => $doc->id]);
                    $count++;
                }

                $batch->update(['status' => $batch->drafts()->where('status', FoundationSkDraft::STATUS_DRAFT)->exists() ? 'draft' : 'generated']);

                return $count;
            });
        } catch (\Throwable $e) {
            foreach ($createdPaths as $path) Storage::disk(FoundationSkDocumentService::DISK)->delete($path);
            throw $e;
        }

        foreach (array_unique($oldPaths) as $old) Storage::disk(FoundationSkDocumentService::DISK)->delete($old);

        return ['created' => $created, 'skipped' => $skipped];
    }
}
