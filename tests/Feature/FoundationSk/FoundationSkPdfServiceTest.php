<?php

namespace Tests\Feature\FoundationSk;

use App\Models\{Employee, EmployeeAssignment, FoundationSkTemplate, User};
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

        foreach (['Nomor : 0007/SK', 'Siti Guru', 'Wonosari', '17 Mei 1990', 'class="signature"', 'Ketua Uji', '01-07-2026', 'class="copies"', 'Kepala Siti Guru'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringStartsWith('%PDF-', app(FoundationSkPdfService::class)->pdf($template, $user, ['nomor_sk' => '0007/SK']));
    }

    private function completeTeacher(): User
    {
        $foundation = \App\Models\Foundation::factory()->create();
        $school = \App\Models\School::create(['foundation_id' => $foundation->id, 'name' => "MI Ma'arif Contoh", 'npsn' => '20400001', 'school_level' => 'MI', 'address' => 'Jl. Sekolah 1', 'is_active' => true]);
        $user = User::factory()->create(['name' => 'Siti Aminah']);
        $employee = Employee::factory()->create([
            'user_id' => $user->id, 'school_id' => $school->id, 'foundation_id' => $foundation->id, 'is_active' => true, 'name' => 'Siti Aminah',
            'employee_code' => 'EW-0099', 'nuptk' => '1234567890', 'nip' => null, 'birth_place' => 'Wonosari', 'birth_date' => '1990-05-17',
            'last_education' => 'S1', 'program_study' => 'PGMI', 'employment_status' => 'GTY', 'address' => "Jl. Mawar 5\nWonosari",
        ]);
        $position = \App\Models\EmployeePosition::factory()->create(['name' => 'Guru Kelas']);
        EmployeeAssignment::factory()->create([
            'employee_id' => $employee->id, 'employee_position_id' => $position->id, 'foundation_id' => $foundation->id, 'school_id' => $school->id,
            'start_date' => '2024-07-01', 'end_date' => '2027-06-30', 'decree_period' => 'Juli', 'status' => 'active',
        ]);

        return User::query()->with('employee')->find($user->id);
    }

    public function test_every_editor_placeholder_is_filled_from_real_teacher_data(): void
    {
        $user = $this->completeTeacher();
        $tokens = ['nama_lengkap', 'email', 'nis', 'nuptk', 'nip', 'tempat_lahir', 'tgl_lahir', 'tmt', 'alamat', 'nama_kelas', 'nama_sekolah', 'nama_jurusan',
            'ketugasan', 'periode_sk', 'tmt_mulai', 'prodi_studi', 'nomor_sk', 'tanggal_sk', 'tanggal_mulai', 'tanggal_selesai', 'masa_aktif', 'tahun'];
        $template = $this->template(['builder_data' => [
            'header' => ['top_text' => 'KOP'], 'decision' => ['title' => 'SK', 'number' => 'Nomor : {{nomor_sk}}'],
            'sections' => ['menetapkan' => collect($tokens)->map(fn ($t) => "$t=[[{{{$t}}}]]")->implode("\n")],
        ]]);

        $html = app(FoundationSkPdfService::class)->renderHtml($template, $user, ['nomor_sk' => '0042/SK.LPM/VII/2027', 'tanggal_sk' => '1 Juli 2027', 'periode' => 'Juli', 'periode_sk' => 'Juli 2027', 'tahun' => 2027]);

        $expected = [
            'nama_lengkap' => 'Siti Aminah', 'nis' => 'EW-0099', 'nuptk' => '1234567890', 'tempat_lahir' => 'Wonosari', 'tgl_lahir' => '17 Mei 1990',
            'tmt' => '1 Juli 2024', 'alamat' => 'Jl. Mawar 5, Wonosari', 'nama_kelas' => "MI Ma&#039;arif Contoh", 'nama_sekolah' => "MI Ma&#039;arif Contoh",
            'ketugasan' => 'Guru Kelas', 'periode_sk' => 'Juli 2027', 'tmt_mulai' => 'S1', 'prodi_studi' => 'PGMI', 'nomor_sk' => '0042/SK.LPM/VII/2027',
            'tanggal_sk' => '1 Juli 2027', 'tanggal_mulai' => '1 Juli 2024', 'tanggal_selesai' => '30 Juni 2027', 'masa_aktif' => '1 Juli 2024 s.d. 30 Juni 2027', 'tahun' => '2027',
        ];
        foreach ($expected as $token => $value) {
            $this->assertStringContainsString("$token=[[$value]]", $html, "Placeholder {{{$token}}} tidak terisi benar");
        }
        $this->assertStringContainsString('Nomor : 0042/SK.LPM/VII/2027', $html);
        $this->assertStringContainsString('nama_jurusan=[[', $html);
        $this->assertStringNotContainsString('{{', $html);
    }

    public function test_template_preview_uses_real_teacher_data_and_sample_number(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->completeTeacher();
        $admin = User::factory()->create();
        $admin->assignRole(User::ROLE_ADMIN_INDUK);
        $admin->givePermissionTo(['sk-yayasan.view', 'sk-yayasan.manage']);
        $template = $this->template();

        $this->actingAs($admin)->get(route('foundation-sk.templates.preview', $template))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_legacy_angle_bracket_placeholders_and_dirty_signature_fields_render_correctly(): void
    {
        $school = new \App\Models\School(['name' => "MI Ma'arif Wonosari", 'school_level' => 'MI']);
        $assignment = new EmployeeAssignment(['start_date' => '2024-07-01', 'end_date' => '2027-06-30']);
        $assignment->setRelation('position', new \App\Models\EmployeePosition(['name' => 'Guru Kelas']))->setRelation('school', $school);
        $employee = new Employee(['name' => 'Siti Aminah', 'employee_code' => 'EW-1', 'nuptk' => '999', 'birth_place' => 'Wonosari', 'birth_date' => '1990-05-17', 'employment_status' => 'GTY']);
        $employee->setRelation('currentAssignment', $assignment)->setRelation('school', $school);
        $user = new User(['name' => 'Siti Aminah']);
        $user->setRelation('employee', $employee);
        $template = new FoundationSkTemplate();
        $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => [
            'decision' => ['title' => 'SK', 'number' => 'Nomor : <<Nomor>><<Nomor SK 2026>>'],
            'sections' => ['menetapkan' => "Pertama : x\n1. Nama : <<Nama>>\n2. TTL : <<TempatLahir>>, <<TanggalLahir>>\n3. <<EWANUGK>> <<NUPTK>> <<Asal Madrasah/Sekolah>> <<Mata Pelajaran>> <<Tahun Pelajaran>> <<Tanggal Berlaku>> <<Tanggal Berakhir>> <<Jenis Kepegawaian>>"],
            'signature' => ['ditetapkan_di' => 'Ditetapkan di : Gunungkidul', 'label_tanggal' => 'Gunungkidul'],
            'copies' => ['items' => 'Kepala <<Induk Instansi>> Kab. Gunungkidul; Kepala <<Asal Madrasah/Sekolah>>'],
        ]])->syncOriginal();

        $html = app(FoundationSkPdfService::class)->renderHtml($template, $user, ['nomor_sk' => '0012/SK.X', 'nomor_urut' => '0012', 'nomor_teks' => 'SK.X', 'tahun_pelajaran' => '2026/2027']);

        foreach (['Nomor : 0012/SK.X', 'Siti Aminah', 'Wonosari, 17 Mei 1990', 'EW-1 999', "MI Ma&#039;arif Wonosari", 'Guru Kelas', '2026/2027', '1 Juli 2024', '30 Juni 2027', 'Guru Tetap Yayasan', 'Kantor Kementerian Agama'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('&lt;&lt;', $html);
        $this->assertStringNotContainsString('Ditetapkan di : Gunungkidul', $html);
        $this->assertStringContainsString('<span>Ditetapkan di</span><b>:</b><span>Gunungkidul</span>', $html);
        $this->assertStringContainsString('<span>Pada Tanggal</span>', $html);
    }

    public function test_uppercase_source_data_is_tidied_in_the_document(): void
    {
        $school = new \App\Models\School(['name' => 'MI YAPPI BALEHARJO', 'school_level' => 'MI']);
        $employee = new Employee(['name' => 'SITI AMINAH, S.PD.I', 'birth_place' => 'WONOSARI', 'birth_date' => '1990-05-17', 'program_study' => 'PENDIDIKAN GURU MADRASAH IBTIDAIYAH (PGMI)']);
        $employee->setRelation('currentAssignment', null)->setRelation('school', $school);
        $user = new User(['name' => 'X']);
        $user->setRelation('employee', $employee);
        $template = new FoundationSkTemplate();
        $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => [
            'sections' => ['menetapkan' => "Pertama : x\n1. Nama : <<Nama>>\n2. TTL : {{tempat_lahir}}\n3. Prodi : <<Program Studi>>\n4. Sekolah : <<Asal Madrasah/Sekolah>>"],
        ]])->syncOriginal();

        $html = app(FoundationSkPdfService::class)->renderHtml($template, $user, []);

        foreach (['>Siti Aminah, S.Pd.I<', '>Wonosari<', '>Pendidikan Guru Madrasah Ibtidaiyah (PGMI)<', '>MI YAPPI Baleharjo<'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_masa_berlaku_from_values_overrides_assignment_dates(): void
    {
        $employee = new Employee(['name' => 'Budi']);
        $employee->setRelation('currentAssignment', new EmployeeAssignment(['start_date' => '2024-07-01', 'end_date' => '2025-06-30']));
        $user = new User(['name' => 'Budi']);
        $user->setRelation('employee', $employee);
        $template = new FoundationSkTemplate();
        $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => [
            'sections' => ['menetapkan' => 'Pertama : mulai <<Tanggal Berlaku>> sampai <<Tanggal Berakhir>> ({{masa_aktif}})'],
        ]])->syncOriginal();

        $html = app(FoundationSkPdfService::class)->renderHtml($template, $user, ['berlaku_mulai' => '2027-01-01', 'berlaku_sampai' => '2027-12-31']);
        $this->assertStringContainsString('mulai 1 Januari 2027 sampai 31 Desember 2027 (1 Januari 2027 s.d. 31 Desember 2027)', $html);

        $fallback = app(FoundationSkPdfService::class)->renderHtml($template, $user, []);
        $this->assertStringContainsString('mulai 1 Juli 2024 sampai 30 Juni 2025', $fallback);
    }

    public function test_induk_instansi_follows_school_type(): void
    {
        $cases = ['MI' => 'Kantor Kementerian Agama', 'MTs' => 'Kantor Kementerian Agama', 'SMP' => 'Dinas Pendidikan', 'SD' => 'Dinas Pendidikan'];
        foreach ($cases as $level => $expected) {
            $school = new \App\Models\School(['name' => $level.' Contoh', 'school_level' => $level]);
            $employee = new Employee(['name' => 'Budi']);
            $employee->setRelation('currentAssignment', null)->setRelation('school', $school);
            $user = new User(['name' => 'Budi']);
            $user->setRelation('employee', $employee);
            $template = new FoundationSkTemplate();
            $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => ['copies' => ['items' => 'Kepala <<Induk Instansi>> Kab. Gunungkidul']]])->syncOriginal();
            $this->assertStringContainsString('Kepala '.$expected.' Kab.', app(FoundationSkPdfService::class)->renderHtml($template, $user, []), $level);
        }

        // level kosong: ditebak dari nama sekolah
        $school = new \App\Models\School(['name' => 'SMP Ma\'arif 1 Wonosari']);
        $employee = new Employee(['name' => 'Budi']);
        $employee->setRelation('currentAssignment', null)->setRelation('school', $school);
        $user = new User(['name' => 'Budi']);
        $user->setRelation('employee', $employee);
        $template = new FoundationSkTemplate();
        $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => ['copies' => ['items' => 'Kepala <<Induk Instansi>> Kab. X']]])->syncOriginal();
        $this->assertStringContainsString('Kepala Dinas Pendidikan Kab.', app(FoundationSkPdfService::class)->renderHtml($template, $user, []));
    }

    public function test_pdf_is_compacted_to_one_page_when_content_slightly_overflows(): void
    {
        $user = new User(['name' => 'Budi']);
        $user->setRelation('employee', (new Employee(['name' => 'Budi']))->setRelation('currentAssignment', null));
        $template = new FoundationSkTemplate();
        $make = fn (int $rep) => $template->forceFill(['name' => 'T', 'paper_size' => 'A4', 'orientation' => 'portrait', 'builder_data' => [
            'sections' => ['menimbang' => str_repeat('Bahwa pertimbangan yang cukup panjang untuk menguji pemadatan halaman dokumen. ', $rep), 'menetapkan' => 'Pertama : isi'],
            'copies' => ['title' => 'Tembusan Yth;', 'items' => 'Satu; Dua; Tiga'],
        ]])->syncOriginal();
        $pages = fn (string $pdf): int => preg_match_all('/\/Type\s*\/Page[^s]/', $pdf);

        $service = app(FoundationSkPdfService::class);
        $raw = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($service->renderHtml($make(48), $user, [], 1.0))->setPaper('a4', 'portrait');
        $raw->output();
        $this->assertGreaterThan(1, $raw->getDomPDF()->getCanvas()->get_page_count(), 'prasyarat: ukuran normal harus lebih dari 1 halaman');
        $this->assertSame(1, $pages($service->pdf($make(48), $user, []))); // melebihi 1 halaman pada ukuran normal, dipadatkan
        $this->assertGreaterThan(1, $pages($service->pdf($make(120), $user, []))); // terlalu panjang: tidak dipaksa
    }
}
