<?php

namespace Tests\Feature\FoundationSk;

use App\Models\{Employee, FoundationSkTemplate, User};
use App\Services\FoundationSkPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationSkPdfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Dua koneksi ke satu file SQLite di lingkungan test: bagikan satu PDO agar tidak saling mengunci.
        \Illuminate\Support\Facades\DB::connection('sidikma_induk')->setPdo(\Illuminate\Support\Facades\DB::connection()->getPdo());
    }

    private function template(array $overrides = []): FoundationSkTemplate
    {
        return FoundationSkTemplate::create(array_merge([
            'name' => 'Builder PDF', 'slug' => 'builder-pdf-'.uniqid(), 'paper_size' => 'A4', 'orientation' => 'portrait',
            'content' => 'Legacy {{nama_lengkap}}', 'html_template' => 'Legacy', 'custom_css' => '.old{}', 'is_active' => true,
            'builder_data' => ['header' => ['top_text' => 'KOP', 'institution_name' => 'Yayasan Maju', 'address' => 'Jl. Merdeka 1', 'whatsapp' => '0812', 'email' => 'info@y.test'], 'decision' => ['title' => 'SK Pengangkatan', 'number' => '{{nomor_sk}}', 'opening' => 'Dengan ini menetapkan {{periode}} {{tahun}} {{teks_nomor_sk}}'], 'sections' => ['menimbang' => 'Menimbang isi {{nis}} {{nip}} {{nuptk}}', 'mengingat' => 'Mengingat isi', 'memutuskan' => 'Memutuskan isi', 'menetapkan' => 'Menetapkan isi {{nama_lengkap}}'], 'fonts' => ['body' => 11]],
        ], $overrides));
    }

    public function test_builder_data_and_runtime_placeholders_are_rendered(): void
    {
        $user = User::factory()->create(['name' => 'Budi Tester']);
        Employee::factory()->create(['user_id' => $user->id, 'name' => 'Budi Tester', 'nip' => 'NIP-2', 'nuptk' => 'NUPTK-3']);
        $user->setRelation('employee', Employee::query()->where('user_id', $user->id)->first());
        $html = app(FoundationSkPdfService::class)->renderHtml($this->template(), $user, ['periode' => '2026/2027', 'tahun' => 2026, 'nomor_sk' => '0099/SK', 'teks_nomor_sk' => 'SK Yayasan', 'jabatan' => 'Guru', 'nis' => 'NIS-1', 'nip' => 'NIP-2', 'nuptk' => 'NUPTK-3', 'nama_sekolah' => 'Sekolah Contoh']);

        foreach (['Yayasan Maju', 'Jl. Merdeka 1', 'SK Pengangkatan', 'Dengan ini menetapkan', 'Menimbang isi', 'Mengingat isi', 'Menetapkan isi', 'Budi Tester', 'NIP-2', 'NUPTK-3', '2026/2027', '0099/SK'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringStartsWith('%PDF-', app(FoundationSkPdfService::class)->pdf($this->template(), $user, ['nomor_sk' => '0099/SK']));
    }

    public function test_missing_user_data_is_safe_and_legacy_template_still_renders(): void
    {
        $service = app(FoundationSkPdfService::class);
        $html = $service->renderHtml($this->template(), null);
        $this->assertStringContainsString('-', $html);
        $legacy = $this->template(['builder_data' => null, 'content' => '<p>{{nama_lengkap}} {{email}}</p>']);
        $this->assertStringContainsString('-', $service->renderHtml($legacy));
        $this->assertStringContainsString('%PDF-', $service->pdf($legacy));
    }

    public function test_paper_size_orientation_are_carried_to_rendered_document(): void
    {
        foreach ([['A4', 'portrait'], ['F4', 'landscape'], ['Legal', 'portrait']] as [$size, $orientation]) {
            $html = app(FoundationSkPdfService::class)->renderHtml($this->template(['paper_size' => $size, 'orientation' => $orientation]));
            $this->assertStringContainsString("@page{size:".strtoupper($size)." {$orientation};margin:0}", $html);
        }
    }

    public function test_generated_html_matches_preview_layout_and_fills_placeholders(): void
    {
        $user = User::factory()->create(['name' => 'Siti Guru']);
        // Tanpa disimpan: menghindari kunci SQLite antar-koneksi pada lingkungan test ini.
        $employee = new Employee(['name' => 'Siti Guru', 'birth_place' => 'Wonosari', 'birth_date' => '1990-05-17']);
        $employee->setRelation('currentAssignment', null)->setRelation('school', null);
        $user->setRelation('employee', $employee);
        $template = $this->template(['builder_data' => [
            'header' => ['top_text' => 'KOP'], 'decision' => ['title' => 'SK', 'number' => 'Nomor : {{nomor_sk}}', 'opening' => ''],
            'sections' => ['menetapkan' => "Pertama : Guru tersebut di bawah ini :\n1. Nama : {{nama_lengkap}}\n2. TTL : {{tempat_lahir}}, {{tgl_lahir}}; Kedua : berlaku"],
            'signature' => ['nama' => 'Ketua Uji', 'tanggal_penetapan' => '{{tanggal_penetapan}}'],
            'copies' => ['title' => 'Tembusan', 'items' => "Kepala {{nama_lengkap}}"],
        ]]);

        $html = app(FoundationSkPdfService::class)->renderHtml($template, $user, ['nomor_sk' => '0007/SK', 'tanggal_penetapan' => '01-07-2026']);

        foreach (['Nomor : 0007/SK', 'Siti Guru', 'Wonosari', '17-05-1990', 'class="signature"', 'Ketua Uji', '01-07-2026', 'class="copies"', 'Kepala Siti Guru'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringStartsWith('%PDF-', app(FoundationSkPdfService::class)->pdf($template, $user, ['nomor_sk' => '0007/SK']));
    }
}
