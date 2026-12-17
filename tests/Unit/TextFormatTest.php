<?php

namespace Tests\Unit;

use App\Support\TextFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextFormatTest extends TestCase
{
    #[DataProvider('names')]
    public function test_person_name_keeps_degrees(string $input, string $expected): void
    {
        $this->assertSame($expected, TextFormat::personName($input));
    }

    public static function names(): array
    {
        return [
            'gelar belakang dengan koma' => ['SITI AMINAH, S.PD.I', 'Siti Aminah, S.Pd.I'],
            'gelar tanpa koma' => ['siti aminah s.pd.i', 'Siti Aminah S.Pd.I'],
            'gelar depan dan belakang' => ['DRS. H. SANGKIN, M.PD.', 'Drs. H. Sangkin, M.Pd.'],
            'sudah benar tidak berubah' => ['Muhammad Ali, S.Ag., M.Pd.I', 'Muhammad Ali, S.Ag., M.Pd.I'],
            'tanda hubung dan bin' => ['MUHAMMAD AL-FATIH BIN ABDULLAH', 'Muhammad Al-Fatih bin Abdullah'],
            'inisial huruf kecil' => ['m. yusuf, s.kom', 'M. Yusuf, S.Kom'],
            'apostrof' => ["NU'MAN HAKIM", "Nu'man Hakim"],
            'kosong' => ['', ''],
            'spasi ganda' => ["  budi   santoso ", 'Budi Santoso'],
        ];
    }

    #[DataProvider('titles')]
    public function test_title_keeps_acronyms(string $input, string $expected): void
    {
        $this->assertSame($expected, TextFormat::title($input));
    }

    public static function titles(): array
    {
        return [
            'contoh dari pengguna' => ['MI YAPPI BALEHARJO', 'MI YAPPI Baleharjo'],
            'MTs baku' => ["MTS MA'ARIF NU 1 WONOSARI", "MTs Ma'arif NU 1 Wonosari"],
            'sudah benar' => ["MI Ma'arif Wonosari", "MI Ma'arif Wonosari"],
            'tempat lahir' => ['WONOSARI', 'Wonosari'],
            'tempat dua kata' => ['gunung kidul', 'Gunung Kidul'],
            'program studi dengan singkatan' => ['PENDIDIKAN GURU MADRASAH IBTIDAIYAH (PGMI)', 'Pendidikan Guru Madrasah Ibtidaiyah (PGMI)'],
            'kata sambung' => ['PENDIDIKAN DAN PELATIHAN', 'Pendidikan dan Pelatihan'],
            'romawi' => ['SDN KARANGMOJO II', 'SDN Karangmojo II'],
            'singkatan alamat' => ['KAB. GUNUNGKIDUL', 'Kab. Gunungkidul'],
            'kosong' => ['', ''],
        ];
    }
}
