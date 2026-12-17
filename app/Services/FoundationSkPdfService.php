<?php

namespace App\Services;

use App\Models\{FoundationSkTemplate, User};
use App\Support\TextFormat;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FoundationSkPdfService
{
    public function renderHtml(FoundationSkTemplate $template, ?User $user = null, array $values = [], float $fit = 1.0): string
    {
        $builder = $template->builder_data;
        $hasBuilder = is_array($builder) && ($template->getRawOriginal('builder_data') !== null);
        if (! $hasBuilder) {
            return $this->renderLegacy($template, $user, $values);
        }

        $map = $this->placeholderMap($user, $values);

        // Satu sumber tampilan: view yang sama dipakai preview template dan PDF hasil generate.
        return view('foundation-sk.pdf', [
            'template' => $template,
            'fit' => $fit,
            'signatureOverride' => (array) ($values['signature_override'] ?? []),
            'fill' => fn (string $text): string => $this->fillPlaceholders($text, $map),
        ])->render();
    }

    /** Skala terkecil yang masih terbaca saat dokumen dipadatkan agar muat satu halaman. */
    private const MIN_FIT = 0.8;

    /**
     * PDF satu halaman: jika isi melebihi satu halaman, huruf dan jarak diperkecil bertahap
     * (maksimal sampai MIN_FIT) hingga muat. Dokumen yang memang sangat panjang tetap boleh lebih dari satu halaman.
     */
    public function pdf(FoundationSkTemplate $template, ?User $user = null, array $values = []): string
    {
        $paper = strtolower((string) ($template->paper_size ?: 'A4'));
        $orientation = $template->orientation === 'landscape' ? 'landscape' : 'portrait';
        $output = '';

        for ($fit = 1.0; $fit >= self::MIN_FIT - 0.001; $fit = round($fit - 0.02, 2)) {
            $pdf = Pdf::loadHTML($this->renderHtml($template, $user, $values, $fit))->setPaper($paper, $orientation);
            $output = $pdf->output();

            if ($pdf->getDomPDF()->getCanvas()->get_page_count() <= 1) break;
        }

        return $output;
    }

    private function renderLegacy(FoundationSkTemplate $template, ?User $user, array $values): string
    {
        return $this->document($template, $this->replacePlaceholders((string) ($template->content ?? $template->html_template), $this->placeholderMap($user, $values)), (string) ($template->custom_css ?? $template->css_template));
    }

    /**
     * Peta placeholder -> nilai. Nama token mengikuti daftar "Placeholder Data Users" di editor template.
     * Token yang tidak dikenal tidak pernah menghasilkan error; ditampilkan sebagai "-".
     */
    private function placeholderMap(?User $user, array $values): array
    {
        $employee = $user?->employee;
        $assignment = $employee?->currentAssignment;
        $school = $assignment?->school ?: $employee?->school ?: $user?->memberships()->active()->first()?->school;

        $long = static function (mixed $value): string {
            if (blank($value)) return '-';
            try { return Carbon::parse($value)->locale('id')->translatedFormat('j F Y'); } catch (\Throwable) { return (string) $value; }
        };
        $orDash = static fn (mixed $value): string => filled($value) ? (string) $value : '-';

        $name = TextFormat::personName($employee?->name ?: $user?->name ?: $user?->nama_lengkap);
        $birthPlace = TextFormat::title($employee?->birth_place);
        $study = TextFormat::title($employee?->program_study);
        $schoolName = TextFormat::title($school?->name);
        $code = $employee?->employee_code;
        $start = $assignment?->start_date;
        $end = $assignment?->end_date;
        // Masa berlaku SK yang diisi di generate/draft menggantikan tanggal penugasan.
        $validFrom = filled($values['berlaku_mulai'] ?? null) ? $values['berlaku_mulai'] : $start;
        // Jika masa berlaku diisi, tanggal akhir lama dari penugasan tidak boleh ikut tercampur.
        $validTo = filled($values['berlaku_sampai'] ?? null) ? $values['berlaku_sampai'] : (filled($values['berlaku_mulai'] ?? null) ? null : $end);
        $period = (string) ($values['periode'] ?? '');
        $year = $values['tahun'] ?? (preg_match('/(19|20)\d{2}/', $period, $match) ? (int) $match[0] : now()->year);
        $skDate = $values['tanggal_sk'] ?? $long(now());
        $status = $employee ? $employee::employmentStatusLabel($employee->employment_status) : '-';
        $education = $orDash($employee?->last_education);
        $address = $orDash(preg_replace('/\s*[\r\n]+\s*/', ', ', (string) $employee?->address));
        $validity = blank($validFrom) ? '-' : ($long($validFrom).(blank($validTo) ? ' s.d. selesai' : ' s.d. '.$long($validTo)));

        return array_merge([
            // identitas
            'nama_lengkap' => $orDash($name), 'nama' => $orDash($name), 'name' => $orDash($name),
            'email' => $orDash($employee?->email ?: $user?->email),
            'nik' => $orDash($employee?->nik),
            'nis' => $orDash($code), 'employee_code' => $orDash($code), 'ewanugk' => $orDash($code),
            'nip' => $orDash($employee?->nip),
            'nuptk' => $orDash($employee?->nuptk), 'nuptk_npk' => $orDash($employee?->nuptk),
            'tempat_lahir' => $orDash($birthPlace),
            'tgl_lahir' => $long($employee?->birth_date), 'tanggal_lahir' => $long($employee?->birth_date),
            'tempat_tanggal_lahir' => $orDash($birthPlace).', '.$long($employee?->birth_date),
            'alamat' => $address, 'alamat_html' => $address,
            // pendidikan & status
            'pendidikan' => $education, 'pendidikan_terakhir' => $education, 'tmt_mulai' => $education,
            'program_studi' => $orDash($study), 'prodi_studi' => $orDash($study),
            'status_kepegawaian' => $status, 'nama_jurusan' => $status,
            'jenis_pegawai' => $orDash($employee?->employee_type),
            // penugasan
            'jabatan' => $orDash($assignment?->position?->name), 'ketugasan' => $orDash($assignment?->position?->name),
            'tmt' => $long($start), 'tmt_pertama' => $long($employee?->assignments()->min('start_date') ?? $start),
            'tanggal_mulai' => $long($validFrom), 'tanggal_berakhir' => $long($validTo), 'tanggal_selesai' => $long($validTo),
            'masa_aktif' => $validity,
            'gaji_pokok' => '-', 'tunjangan_lain' => '-',
            // sekolah ("nama_kelas" di editor = nama madrasah/sekolah)
            'nama_sekolah' => $orDash($schoolName), 'nama_kelas' => $orDash($schoolName),
            'alamat_sekolah' => $orDash($school?->address), 'npsn' => $orDash($school?->npsn), 'jenjang_sekolah' => $orDash($school?->school_level),
            // dokumen
            'periode' => $orDash($period), 'periode_sk' => $orDash($period), 'tahun' => $year,
            'nomor_sk' => $values['nomor_sk'] ?? '0001/SK/YYS/'.$year,
            'teks_nomor_sk' => $orDash($values['teks_nomor_sk'] ?? null),
            'tanggal_penetapan' => $values['tanggal_penetapan'] ?? $skDate, 'tanggal_sk' => $skDate,
            'tanggal_cetak' => $long(now()), 'waktu_cetak' => now()->format('d-m-Y H:i'),
            'bulan' => now()->locale('id')->translatedFormat('F'),
            'tahun_pelajaran' => $values['tahun_pelajaran'] ?? FoundationSkBatchService::schoolYear(now()),
            'induk_instansi' => $this->parentInstitution($school?->school_level, $school?->name),
            'nomor_urut' => $values['nomor_urut'] ?? '0001', 'nomor_teks' => $values['nomor_teks'] ?? '',
        ], $values);
    }

    /** Induk instansi: MI/MTs/MA/RA (madrasah) -> Kantor Kementerian Agama; SD/SMP/SMA/SMK/TK -> Dinas Pendidikan. */
    private function parentInstitution(?string $level, ?string $schoolName = null): string
    {
        $pattern = '/(?<![a-z])(ra|bustanul|mi|mts|ma|mak|madrasah|raudlatul|raudhatul)(?![a-z])/i';
        $general = '/(?<![a-z])(tk|sd|sdit|smp|smpit|sma|smk|paud|kb)(?![a-z])/i';

        foreach ([$level, $schoolName] as $text) {
            // Untuk nama sekolah cukup kata pertamanya (jenjang), agar "SMP Ma'arif" tidak terbaca "MA".
            $text = $text === $schoolName ? (string) strtok(trim((string) $text), ' ') : trim((string) $text);
            if ($text === '') continue;
            if (preg_match($pattern, $text) === 1) return 'Kantor Kementerian Agama';
            if (preg_match($general, $text) === 1) return 'Dinas Pendidikan';
        }

        return '-';
    }

    /** Alias penanda gaya lama <<...>> (kunci dinormalisasi: huruf kecil, tanpa spasi/simbol) ke kunci peta. */
    private const LEGACY_ALIASES = [
        'nama' => 'nama_lengkap', 'tempatlahir' => 'tempat_lahir', 'tanggallahir' => 'tgl_lahir', 'ewanugk' => 'nis',
        'tmt' => 'tmt_pertama', 'pendidikandantahunlulus' => 'pendidikan_terakhir', 'jeniskepegawaian' => 'status_kepegawaian',
        'asalmadrasahsekolah' => 'nama_sekolah', 'asalmadrasah' => 'nama_sekolah', 'asalsekolah' => 'nama_sekolah', 'madrasahsekolah' => 'nama_sekolah',
        'matapelajaran' => 'ketugasan', 'tanggalberlaku' => 'tanggal_mulai', 'tanggalberakhir' => 'tanggal_selesai',
    ];

    /** Mengganti placeholder tanpa escape ({{token}} dan <<Token>>); view Blade yang melakukan escape saat menampilkan. */
    private function fillPlaceholders(string $text, array $map): string
    {
        $text = preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => (string) (($map[$m[1]] ?? null) ?: '-'), $text);

        $normalized = [];
        foreach ($map as $key => $value) {
            if (is_scalar($value)) $normalized[preg_replace('/[^a-z0-9]/', '', strtolower($key))] = $value;
        }

        return preg_replace_callback('/<<\s*([^<>]+?)\s*>>/u', function (array $m) use ($map, $normalized): string {
            $key = preg_replace('/[^a-z0-9]/', '', mb_strtolower($m[1]));
            // "<<Nomor>><<Nomor SK 2026>>": nomor urut, lalu "/teks nomor".
            if (str_starts_with($key, 'nomorsk')) { $suffix = trim((string) ($map['nomor_teks'] ?? '')); return $suffix === '' ? '' : '/'.ltrim($suffix, '/'); }
            if ($key === 'nomor') return (string) ($map['nomor_urut'] ?? '-');
            $alias = self::LEGACY_ALIASES[$key] ?? null;
            $value = $alias !== null ? ($map[$alias] ?? null) : ($normalized[$key] ?? null);

            return filled($value) ? (string) $value : '-';
        }, $text);
    }

    private function replacePlaceholders(string $text, array $map): string { return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => $this->escape((string) ($map[$m[1]] ?? '-')), $text); }
    private function escape(mixed $value): string { return e((string) ($value ?? '-')); }
    private function document(FoundationSkTemplate $template, string $body, string $css): string { $size = in_array(strtoupper((string) $template->paper_size), ['A4', 'F4', 'LEGAL', 'LETTER'], true) ? strtoupper((string) $template->paper_size) : 'A4'; $orientation = $template->orientation === 'landscape' ? 'landscape' : 'portrait'; $base = '@page{size:'.$size.' '.$orientation.';margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0;background:#fff;color:#111;font-family:"Times New Roman",serif}body{font-size:11pt}.sk-letterhead{border-bottom:1.2pt solid #111;padding-bottom:2mm;margin-bottom:8mm}.sk-letterhead table{width:100%;border-collapse:collapse;table-layout:fixed}.sk-letterhead td{vertical-align:middle;text-align:center}.sk-letterhead td:nth-child(2){text-align:right!important}.sk-letterhead td:nth-child(2)>div:first-child{font-family:"Bodoni 72","Bodoni MT",Didot,serif}.sk-letterhead td:nth-child(2)>h1,.sk-letterhead td:nth-child(2)>div:nth-of-type(2){font-family:Calibri,Arial,sans-serif}.sk-logo{width:48mm}.sk-logo img{display:block;width:44.45mm;height:28.95mm;object-fit:contain;margin:auto}.sk-mark{width:10mm}.sk-top{font-size:11pt;font-weight:700}.sk-letterhead h1{font-size:16pt;line-height:1.05;margin:1mm 0;font-weight:700;text-align:right!important}.sk-letterhead div{font-size:9pt;line-height:1.15}.sk-content{line-height:1.15}.sk-content p{margin:2.5mm 0;text-align:justify}.sk-content h2{text-align:center;font-size:12pt;margin:0 0 2mm;font-weight:700}.sk-number{text-align:center;margin-bottom:7mm}.sk-content section{margin:3mm 0}.sk-content ol{margin:1mm 0 2mm;padding-left:10mm}.sk-content li{margin:1mm 0}.sk-content table{width:100%;border-collapse:collapse}.sk-content td{vertical-align:top;padding:0 1mm}.sk-content td:first-child{width:32mm}.signature{margin-left:55%;margin-top:10mm;page-break-inside:avoid}.sk-content img{max-width:100%;height:auto}@media print{html,body{background:#fff}}'.$css; return '<!doctype html><html><head><meta charset="utf-8"><style>'.$base.'</style></head><body>'.$body.'</body></html>'; }
}
