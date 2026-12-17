<?php

namespace App\Support;

/**
 * Perapian huruf untuk dokumen: "SITI AMINAH, S.PD.I" -> "Siti Aminah, S.Pd.I",
 * "MI YAPPI BALEHARJO" -> "MI YAPPI Baleharjo".
 */
class TextFormat
{
    /** Singkatan yang selalu dipertahankan (kunci huruf besar => bentuk baku). Tambahkan di sini bila ada yang kurang. */
    public const ACRONYMS = [
        'MI' => 'MI', 'MTS' => 'MTs', 'MTSN' => 'MTsN', 'MA' => 'MA', 'MAN' => 'MAN', 'MAK' => 'MAK', 'MIN' => 'MIN', 'RA' => 'RA',
        'SD' => 'SD', 'SDN' => 'SDN', 'SDIT' => 'SDIT', 'SMP' => 'SMP', 'SMPN' => 'SMPN', 'SMPIT' => 'SMPIT', 'SMA' => 'SMA', 'SMAN' => 'SMAN',
        'SMK' => 'SMK', 'SMKN' => 'SMKN', 'TK' => 'TK', 'KB' => 'KB', 'PAUD' => 'PAUD', 'TPQ' => 'TPQ', 'TPA' => 'TPA',
        'NU' => 'NU', 'LP' => 'LP', 'PCNU' => 'PCNU', 'PBNU' => 'PBNU', 'PWNU' => 'PWNU', 'MWC' => 'MWC', 'PGRI' => 'PGRI', 'YAPPI' => 'YAPPI',
        'PGMI' => 'PGMI', 'PGSD' => 'PGSD', 'PAI' => 'PAI', 'PBA' => 'PBA', 'PGRA' => 'PGRA', 'PIAUD' => 'PIAUD', 'MPI' => 'MPI', 'BK' => 'BK',
        'TIK' => 'TIK', 'IPA' => 'IPA', 'IPS' => 'IPS', 'PKN' => 'PKn', 'PPKN' => 'PPKn', 'TI' => 'TI', 'SI' => 'SI',
        'UIN' => 'UIN', 'IAIN' => 'IAIN', 'STAIN' => 'STAIN', 'STKIP' => 'STKIP', 'UGM' => 'UGM', 'UNY' => 'UNY', 'UAD' => 'UAD', 'UMY' => 'UMY',
        'DIY' => 'DIY', 'DKI' => 'DKI', 'RI' => 'RI',
    ];

    /** Kata sambung yang ditulis huruf kecil bila bukan kata pertama. */
    private const SMALL_WORDS = ['dan', 'di', 'ke', 'dari', 'untuk', 'yang', 'atau', 'dengan', 'pada', 'bin', 'binti'];

    /** Nama orang. Gelar (S.Pd.I, M.Pd, Drs., H., Hj., ...) dipertahankan/dirapikan, bukan di-huruf-kecilkan. */
    public static function personName(?string $value): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        if ($value === '') return '';

        $out = [];
        foreach (explode(' ', $value) as $i => $token) {
            preg_match('/^(.*?)([,;]*)$/u', $token, $m);
            [$core, $tail] = [$m[1], $m[2]];
            if ($core === '') { $out[] = $token; continue; }

            if (str_contains($core, '.')) {
                $out[] = self::dotted($core).$tail;
            } else {
                $lower = mb_strtolower($core);
                $out[] = ($i > 0 && in_array($lower, ['bin', 'binti'], true) ? $lower : self::capitalizeWord($lower)).$tail;
            }
        }

        return implode(' ', $out);
    }

    /** Nama tempat, program studi, nama sekolah: huruf awal kapital, singkatan baku tetap. */
    public static function title(?string $value): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        if ($value === '') return '';

        $first = true;

        return (string) preg_replace_callback('/\p{L}+(?:[\'’]\p{L}+)*/u', function (array $m) use (&$first): string {
            $word = $m[0];
            $isFirst = $first;
            $first = false;
            $upper = mb_strtoupper($word);

            if (isset(self::ACRONYMS[$upper])) return self::ACRONYMS[$upper];
            if (mb_strlen($word) >= 2 && preg_match('/^[IVX]+$/u', $upper) === 1) return $upper; // angka romawi
            $lower = mb_strtolower($word);
            if (! $isFirst && in_array($lower, self::SMALL_WORDS, true)) return $lower;

            return self::capitalizeWord($lower);
        }, $value);
    }

    /** Token bertitik (gelar/inisial): "S.PD.I" -> "S.Pd.I", "h." -> "H.", "drs." -> "Drs.". */
    private static function dotted(string $token): string
    {
        $segments = explode('.', $token);
        $last = count($segments) - 1;

        return implode('.', array_map(function (string $segment, int $index) use ($last): string {
            if ($segment === '') return '';

            return mb_strlen($segment) === 1 ? mb_strtoupper($segment) : self::capitalizeWord(mb_strtolower($segment));
        }, $segments, array_keys($segments)));
    }

    /** Huruf awal kapital; ikut kapital setelah tanda hubung, tidak setelah apostrof (Ma'arif, Al-Fatih). */
    private static function capitalizeWord(string $lower): string
    {
        return implode('-', array_map(
            fn (string $part): string => $part === '' ? '' : mb_strtoupper(mb_substr($part, 0, 1)).mb_substr($part, 1),
            explode('-', $lower),
        ));
    }
}
