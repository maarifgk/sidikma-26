<?php

namespace App\Services;

use App\Models\{FoundationSkDocument, FoundationSkNumberSetting, FoundationSkTemplate, User};
use Illuminate\Support\Facades\{DB, Storage};

/**
 * Satu-satunya jalur generate SK Yayasan.
 *
 * Nomor, PDF, dan dokumen disimpan dalam SATU transaksi: jika satu guru gagal,
 * counter nomor kembali seperti semula dan file yang sudah ditulis dibersihkan.
 */
class FoundationSkGenerationService
{
    public function __construct(
        private FoundationSkPdfService $pdf,
        private FoundationSkNumberService $numbers,
        private FoundationSkDocumentService $documents,
    ) {}

    public static function yearFromPeriod(string $periode): int
    {
        return preg_match('/(19|20)\d{2}/', $periode, $match) ? (int) $match[0] : (int) now()->year;
    }

    /**
     * @param  iterable<User>  $users
     * @return array{created: list<FoundationSkDocument>, skipped: list<User>}
     *
     * @throws \RuntimeException pesan siap tampil ke admin
     */
    public function generate(FoundationSkTemplate $template, iterable $users, string $periode, User $actor, bool $replaceExisting = false): array
    {
        abort_unless($actor->isAdminInduk() && $actor->can('sk-yayasan.manage'), 403);

        $users = array_values(is_array($users) ? $users : iterator_to_array($users, false));
        if ($users === []) throw new \RuntimeException('Pilih minimal satu guru/pegawai.');
        if (! $template->is_active) throw new \RuntimeException('Template SK tidak aktif.');

        $year = self::yearFromPeriod($periode);
        $skipped = [];
        $targets = [];
        foreach ($users as $user) {
            $exists = FoundationSkDocument::query()->where(['user_id' => $user->id, 'tahun_sk' => $year, 'sk_template_id' => $template->id])->exists();
            if ($exists && ! $replaceExisting) { $skipped[] = $user; continue; }
            $targets[] = $user;
        }
        if ($targets === []) return ['created' => [], 'skipped' => $skipped];

        $createdPaths = [];
        $oldPaths = [];
        try {
            $created = DB::transaction(function () use ($targets, $template, $periode, $year, $actor, &$createdPaths, &$oldPaths): array {
                $setting = FoundationSkNumberSetting::query()->where('periode', $periode)->where('is_active', true)->lockForUpdate()->first();
                if (! $setting) throw new \RuntimeException("Pengaturan nomor SK periode {$periode} belum aktif.");

                foreach ($targets as $user) {
                    if (! $setting->allowsUser($user)) throw new \RuntimeException("Nomor SK periode {$periode} tidak ditujukan untuk {$user->name}.");
                }

                $docs = [];
                foreach ($targets as $user) {
                    $number = $this->numbers->next($periode);
                    $binary = $this->pdf->pdf($template, $user, [
                        'periode' => $periode,
                        'tahun' => $year,
                        'nomor_sk' => $number,
                        'teks_nomor_sk' => (string) ($setting->nomor_text ?? ''),
                        'tanggal_penetapan' => now()->format('d-m-Y'),
                    ]);
                    [$doc, $old, $path] = $this->documents->storeContents($user, $year, $template->id, $binary, $actor, 'SK-'.$user->name.'.pdf');
                    $createdPaths[] = $path;
                    if ($old) $oldPaths[] = $old;
                    $docs[] = $doc;
                }

                return $docs;
            });
        } catch (\Throwable $e) {
            foreach ($createdPaths as $path) Storage::disk(FoundationSkDocumentService::DISK)->delete($path);
            throw $e;
        }

        foreach (array_unique($oldPaths) as $old) Storage::disk(FoundationSkDocumentService::DISK)->delete($old);

        return ['created' => $created, 'skipped' => $skipped];
    }
}
