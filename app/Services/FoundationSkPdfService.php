<?php

namespace App\Services;

use App\Models\{FoundationSkTemplate, User};
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FoundationSkPdfService
{
    public function renderHtml(FoundationSkTemplate $template, ?User $user = null, array $values = []): string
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
            'signatureOverride' => (array) ($values['signature_override'] ?? []),
            'fill' => fn (string $text): string => $this->fillPlaceholders($text, $map),
        ])->render();
    }

    public function pdf(FoundationSkTemplate $template, ?User $user = null, array $values = []): string
    {
        return Pdf::loadHTML($this->renderHtml($template, $user, $values))
            ->setPaper(strtolower((string) ($template->paper_size ?: 'A4')), $template->orientation === 'landscape' ? 'landscape' : 'portrait')
            ->output();
    }

    private function renderLegacy(FoundationSkTemplate $template, ?User $user, array $values): string
    {
        return $this->document($template, $this->replacePlaceholders((string) ($template->content ?? $template->html_template), $this->placeholderMap($user, $values)), (string) ($template->custom_css ?? $template->css_template));
    }

    private function placeholderMap(?User $user, array $values): array
    {
        $employee = $user?->employee;
        $assignment = $employee?->currentAssignment;
        $school = $assignment?->school ?: $employee?->school;
        $date = static function (mixed $value, string $format = 'd-m-Y'): string {
            if (blank($value)) return '-';
            try { return Carbon::parse($value)->format($format); } catch (\Throwable) { return (string) $value; }
        };
        $name = $employee?->name ?: $user?->name ?: $user?->nama_lengkap;
        $employeeCode = $employee?->employee_code;
        $period = $values['periode'] ?? '-';
        $year = $values['tahun'] ?? (preg_match('/(20\d{2}|19\d{2})/', (string) $period, $match) ? (int) $match[1] : now()->year);

        return array_merge([
            'nama_lengkap' => $name, 'nama' => $name, 'name' => $name,
            'email' => $employee?->email ?: $user?->email,
            'nik' => $employee?->nik,
            'nis' => $employeeCode, 'employee_code' => $employeeCode, 'ewanugk' => $employeeCode,
            'nip' => $employee?->nip, 'nuptk' => $employee?->nuptk, 'nuptk_npk' => $employee?->nuptk,
            'tempat_lahir' => $employee?->birth_place,
            'tanggal_lahir' => $date($employee?->birth_date), 'tgl_lahir' => $date($employee?->birth_date),
            'tempat_tanggal_lahir' => trim(($employee?->birth_place ?: '-').' / '.$date($employee?->birth_date)),
            'jabatan' => $assignment?->position?->name,
            'tmt' => $date($assignment?->start_date), 'tmt_pertama' => $date($assignment?->start_date),
            'tanggal_mulai' => $date($assignment?->start_date), 'tanggal_berakhir' => $date($assignment?->end_date),
            'tmt_mulai' => $date($assignment?->start_date), 'tanggal_selesai' => $date($assignment?->end_date),
            'pendidikan' => $employee?->last_education, 'pendidikan_terakhir' => $employee?->last_education,
            'program_studi' => $employee?->program_study, 'prodi_studi' => $employee?->program_study,
            'alamat' => $employee?->address,
            'status_kepegawaian' => $employee ? $employee::employmentStatusLabel($employee->employment_status) : null,
            'jenis_pegawai' => $employee?->employee_type,
            'nama_sekolah' => $school?->name, 'alamat_sekolah' => $school?->address,
            'npsn' => $school?->npsn, 'jenjang_sekolah' => $school?->school_level,
            'periode' => $period, 'periode_sk' => $period, 'tahun' => $year,
            'tanggal_cetak' => now()->format('d-m-Y'),
            'nomor_sk' => $values['nomor_sk'] ?? '0001/SK/YYS/'.$year,
            'teks_nomor_sk' => $values['teks_nomor_sk'] ?? '-',
            'tanggal_penetapan' => $values['tanggal_penetapan'] ?? now()->format('d-m-Y'),
            'tanggal_sk' => $values['tanggal_sk'] ?? now()->format('d-m-Y'),
        ], $values);
    }

    /** Mengganti placeholder tanpa escape; view Blade yang melakukan escape saat menampilkan. */
    private function fillPlaceholders(string $text, array $map): string { return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => (string) (($map[$m[1]] ?? null) ?: '-'), $text); }
    private function replacePlaceholders(string $text, array $map): string { return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => $this->escape((string) ($map[$m[1]] ?? '-')), $text); }
    private function escape(mixed $value): string { return e((string) ($value ?? '-')); }
    private function document(FoundationSkTemplate $template, string $body, string $css): string { $size = in_array(strtoupper((string) $template->paper_size), ['A4', 'F4', 'LEGAL', 'LETTER'], true) ? strtoupper((string) $template->paper_size) : 'A4'; $orientation = $template->orientation === 'landscape' ? 'landscape' : 'portrait'; $base = '@page{size:'.$size.' '.$orientation.';margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0;background:#fff;color:#111;font-family:"Times New Roman",serif}body{font-size:11pt}.sk-letterhead{border-bottom:1.2pt solid #111;padding-bottom:2mm;margin-bottom:8mm}.sk-letterhead table{width:100%;border-collapse:collapse;table-layout:fixed}.sk-letterhead td{vertical-align:middle;text-align:center}.sk-letterhead td:nth-child(2){text-align:right!important}.sk-letterhead td:nth-child(2)>div:first-child{font-family:"Bodoni 72","Bodoni MT",Didot,serif}.sk-letterhead td:nth-child(2)>h1,.sk-letterhead td:nth-child(2)>div:nth-of-type(2){font-family:Calibri,Arial,sans-serif}.sk-logo{width:48mm}.sk-logo img{display:block;width:44.45mm;height:28.95mm;object-fit:contain;margin:auto}.sk-mark{width:10mm}.sk-top{font-size:11pt;font-weight:700}.sk-letterhead h1{font-size:16pt;line-height:1.05;margin:1mm 0;font-weight:700;text-align:right!important}.sk-letterhead div{font-size:9pt;line-height:1.15}.sk-content{line-height:1.15}.sk-content p{margin:2.5mm 0;text-align:justify}.sk-content h2{text-align:center;font-size:12pt;margin:0 0 2mm;font-weight:700}.sk-number{text-align:center;margin-bottom:7mm}.sk-content section{margin:3mm 0}.sk-content ol{margin:1mm 0 2mm;padding-left:10mm}.sk-content li{margin:1mm 0}.sk-content table{width:100%;border-collapse:collapse}.sk-content td{vertical-align:top;padding:0 1mm}.sk-content td:first-child{width:32mm}.signature{margin-left:55%;margin-top:10mm;page-break-inside:avoid}.sk-content img{max-width:100%;height:auto}@media print{html,body{background:#fff}}'.$css; return '<!doctype html><html><head><meta charset="utf-8"><style>'.$base.'</style></head><body>'.$body.'</body></html>'; }
}
