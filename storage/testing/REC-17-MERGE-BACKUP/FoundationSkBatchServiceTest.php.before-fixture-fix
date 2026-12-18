<?php

namespace Tests\Feature\FoundationSk;

use App\Models\{Employee, EmployeeAssignment, FoundationSkBatch, FoundationSkDocument, FoundationSkDraft, FoundationSkTemplate, User};
use App\Services\FoundationSkBatchService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FoundationSkBatchServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private FoundationSkBatchService $service;

    protected function setUp(): void
    {
        parent::setUp();
        // Lingkungan test memakai dua koneksi ke satu file SQLite; bagikan satu PDO agar tidak saling mengunci.
        DB::connection('sidikma_induk')->setPdo(DB::connection()->getPdo());
        Storage::fake('documents');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(User::ROLE_ADMIN_INDUK);
        $this->admin->givePermissionTo('sk-yayasan.manage');
        $this->service = app(FoundationSkBatchService::class);
    }

    private function template(): FoundationSkTemplate
    {
        return FoundationSkTemplate::create(['name' => 'Template', 'slug' => 'template-'.uniqid(), 'paper_size' => 'A4', 'orientation' => 'portrait',
            'html_template' => 'Nomor {{nomor_sk}} untuk {{nama_lengkap}}', 'content' => 'Nomor {{nomor_sk}} untuk {{nama_lengkap}}', 'is_active' => true]);
    }

    /** @return list<User> */
    private function teachers(int $count, ?string $period = null): array
    {
        $users = [];
        for ($i = 0; $i < $count; $i++) {
            $user = User::factory()->create();
            $employee = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
            if ($period) EmployeeAssignment::factory()->create(['employee_id' => $employee->id, 'decree_period' => $period, 'status' => 'active']);
            $users[] = $user;
        }

        return $users;
    }

    private function batchData(FoundationSkTemplate $template, array $override = []): array
    {
        return $override + [
            'name' => 'Perpanjangan Januari', 'sk_template_id' => $template->id, 'scope' => 'period', 'school_id' => null, 'user_id' => null,
            'decree_period' => 'Januari', 'nomor_awal' => 5, 'digit_nomor' => 4, 'nomor_text' => 'SK/{{bulan_romawi}}/{{tahun}}',
            'tanggal_sk' => '2027-01-15', 'signer_name' => 'Ketua Uji', 'signer_title' => 'Ketua',
        ];
    }

    public function test_period_scope_creates_sequential_drafts_without_touching_documents(): void
    {
        $this->teachers(3, 'Januari');
        $this->teachers(1, 'Juli');

        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);
        $drafts = $batch->drafts()->orderBy('nomor_urut')->get();

        $this->assertCount(3, $drafts);
        $this->assertSame([5, 6, 7], $drafts->pluck('nomor_urut')->all());
        $this->assertSame('0005/SK/I/2027', $drafts[0]->nomor_sk);
        $this->assertSame('Ketua Uji', $drafts[0]->signer_name);
        $this->assertDatabaseCount('foundation_sk_documents', 0);
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_masa_berlaku_is_copied_to_drafts_editable_and_used_in_preview(): void
    {
        $this->teachers(1, 'Januari');
        $batch = $this->service->createBatch($this->batchData($this->template(), ['berlaku_mulai' => '2027-01-01', 'berlaku_sampai' => '2027-12-31']), $this->admin);
        $draft = $batch->drafts()->first();

        $this->assertSame('2027-01-01', $draft->berlaku_mulai->toDateString());
        $this->assertSame('2027-12-31', $draft->berlaku_sampai->toDateString());
        $values = $this->service->renderValues($draft);
        $this->assertSame('2027-12-31', $values['berlaku_sampai']);

        $this->service->updateDraft($draft, ['nomor_urut' => $draft->nomor_urut, 'tanggal_sk' => '2027-01-15', 'berlaku_mulai' => '2027-02-01', 'berlaku_sampai' => '', 'signer_name' => 'X', 'signer_title' => 'Y'], $this->admin);
        $this->assertSame('2027-02-01', $draft->fresh()->berlaku_mulai->toDateString());
        $this->assertNull($draft->fresh()->berlaku_sampai);
    }

    public function test_add_draft_appends_teacher_with_next_number_and_rejects_duplicates(): void
    {
        $this->teachers(2, 'Januari');
        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);
        $extra = $this->teachers(1, 'Juli')[0];
        $extraUserId = $extra instanceof \App\Models\Employee ? $extra->user_id : $extra->id;

        $this->assertSame($extraUserId, $this->service->candidates($batch)->first()->user_id);
        $draft = $this->service->addDraft($batch, $extraUserId, $this->admin);

        $this->assertSame(7, $draft->nomor_urut);
        $this->assertSame('0007/SK/I/2027', $draft->nomor_sk);
        $this->assertSame(3, $batch->drafts()->count());
        $this->assertCount(0, $this->service->candidates($batch));

        $this->expectException(\RuntimeException::class);
        $this->service->addDraft($batch, $extraUserId, $this->admin);
    }

    public function test_user_scope_targets_a_single_teacher(): void
    {
        [$a] = $this->teachers(2);
        $batch = $this->service->createBatch($this->batchData($this->template(), ['scope' => 'user', 'user_id' => $a->id, 'decree_period' => null]), $this->admin);

        $this->assertSame([$a->id], $batch->drafts()->pluck('user_id')->all());
    }

    public function test_batch_without_matching_teachers_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->service->createBatch($this->batchData($this->template()), $this->admin);
    }

    public function test_update_batch_applies_signer_and_date_and_can_renumber(): void
    {
        $this->teachers(2, 'Januari');
        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);
        $first = $batch->drafts()->orderBy('nomor_urut')->first();
        $this->service->updateDraft($first, ['nomor_urut' => 50, 'tanggal_sk' => '2027-01-15', 'signer_name' => 'X', 'signer_title' => 'Y'], $this->admin);

        $this->service->updateBatch($batch, ['nomor_awal' => 100, 'tanggal_sk' => '2027-07-01', 'signer_name' => 'Ketua Baru'], true, $this->admin);

        $drafts = $batch->drafts()->orderBy('nomor_urut')->get();
        $this->assertSame([100, 101], $drafts->pluck('nomor_urut')->all());
        $this->assertSame('0100/SK/VII/2027', $drafts[0]->nomor_sk);
        $this->assertSame(['Ketua Baru', 'Ketua Baru'], $drafts->pluck('signer_name')->all());
    }

    public function test_generate_creates_pdf_documents_and_locks_numbers(): void
    {
        $this->teachers(2, 'Januari');
        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);

        $result = $this->service->generate($batch, $this->admin);

        $this->assertSame(2, $result['created']);
        $this->assertSame('generated', $batch->fresh()->status);
        $docs = FoundationSkDocument::query()->orderBy('nomor_sk')->get();
        $this->assertSame(['0005/SK/I/2027', '0006/SK/I/2027'], $docs->pluck('nomor_sk')->all());
        foreach ($docs as $doc) {
            $this->assertSame(2027, $doc->tahun_sk);
            $this->assertStringStartsWith('%PDF-', Storage::disk('documents')->get($doc->file_path));
        }
        $this->assertSame(['generated', 'generated'], $batch->drafts()->pluck('status')->all());
    }

    public function test_number_collision_rolls_back_the_whole_generate(): void
    {
        $users = $this->teachers(2, 'Januari');
        $template = $this->template();
        $other = User::factory()->create();
        FoundationSkDocument::create(['user_id' => $other->id, 'sk_template_id' => $template->id, 'tahun_sk' => 2026, 'original_filename' => 'x.pdf', 'stored_filename' => 'x.pdf',
            'file_path' => 'x/x.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1, 'nomor_sk' => '0006/SK/I/2027']);
        $batch = $this->service->createBatch($this->batchData($template), $this->admin);

        try {
            $this->service->generate($batch, $this->admin);
            $this->fail('Nomor bentrok seharusnya menggagalkan generate.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('0006/SK/I/2027', $e->getMessage());
        }

        $this->assertDatabaseCount('foundation_sk_documents', 1);
        $this->assertSame(['draft', 'draft'], $batch->drafts()->pluck('status')->all());
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_existing_document_is_skipped_unless_replace_requested(): void
    {
        [$user] = $this->teachers(1, 'Januari');
        $template = $this->template();
        $service = $this->service;
        $first = $service->createBatch($this->batchData($template), $this->admin);
        $service->generate($first, $this->admin);
        $old = FoundationSkDocument::first();

        $second = $service->createBatch($this->batchData($template, ['name' => 'Ulang', 'nomor_awal' => 20]), $this->admin);
        $skipped = $service->generate($second, $this->admin);
        $this->assertSame(0, $skipped['created']);
        $this->assertSame([$user->name], $skipped['skipped']);

        $service->generate($second, $this->admin, replaceExisting: true);
        $this->assertDatabaseCount('foundation_sk_documents', 1);
        $new = FoundationSkDocument::first();
        $this->assertSame('0020/SK/I/2027', $new->nomor_sk);
        Storage::disk('documents')->assertMissing($old->file_path);
        Storage::disk('documents')->assertExists($new->file_path);
    }

    public function test_generated_draft_is_locked_and_duplicate_numbers_block_generate(): void
    {
        $this->teachers(2, 'Januari');
        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);
        [$a, $b] = $batch->drafts()->orderBy('nomor_urut')->get()->all();
        $this->service->updateDraft($b, ['nomor_urut' => $a->nomor_urut, 'tanggal_sk' => '2027-01-15'], $this->admin);

        try {
            $this->service->generate($batch, $this->admin);
            $this->fail('Nomor ganda seharusnya ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ganda', $e->getMessage());
        }

        $this->service->updateDraft($b, ['nomor_urut' => 99, 'tanggal_sk' => '2027-01-15'], $this->admin);
        $this->service->generate($batch, $this->admin);
        $this->expectException(\RuntimeException::class);
        $this->service->updateDraft($a->fresh(), ['nomor_urut' => 1, 'tanggal_sk' => '2027-01-15'], $this->admin);
    }

    public function test_preview_pdf_uses_draft_values_and_saves_nothing(): void
    {
        [$user] = $this->teachers(1);
        $batch = $this->service->createBatch($this->batchData($this->template(), ['scope' => 'user', 'user_id' => $user->id, 'decree_period' => null]), $this->admin);

        $this->assertStringStartsWith('%PDF-', $this->service->previewPdf($batch->drafts()->first()));
        $this->assertDatabaseCount('foundation_sk_documents', 0);
    }

    public function test_only_admin_induk_with_manage_permission_can_use_the_service(): void
    {
        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);

        $this->expectException(HttpException::class);
        $this->service->createBatch($this->batchData($this->template()), $schoolAdmin);
    }

    public function test_teacher_can_view_own_generated_document_but_not_others(): void
    {
        [$teacher] = $this->teachers(1, 'Januari');
        $other = User::factory()->create();
        $batch = $this->service->createBatch($this->batchData($this->template()), $this->admin);
        $this->service->generate($batch, $this->admin);
        $doc = FoundationSkDocument::first();

        $this->assertTrue($teacher->can('view', $doc));
        $this->assertFalse($other->can('view', $doc));
        $this->assertInstanceOf(FoundationSkDraft::class, $batch->drafts()->first());
        $this->assertInstanceOf(FoundationSkBatch::class, $batch);
    }

    public function test_deleting_a_batch_removes_its_drafts_but_not_after_pdf_exists(): void
    {
        $this->teachers(2, 'Januari');
        $template = $this->template();
        $batch = $this->service->createBatch($this->batchData($template), $this->admin);

        $this->service->deleteBatch($batch, $this->admin);
        $this->assertDatabaseCount('foundation_sk_batches', 0);
        $this->assertDatabaseCount('foundation_sk_drafts', 0);

        $kept = $this->service->createBatch($this->batchData($template, ['name' => 'Lain']), $this->admin);
        $this->service->generate($kept, $this->admin);
        $this->expectException(\RuntimeException::class);
        $this->service->deleteBatch($kept, $this->admin);
    }
}
