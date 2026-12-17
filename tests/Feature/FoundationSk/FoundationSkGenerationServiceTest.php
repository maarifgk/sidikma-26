<?php

namespace Tests\Feature\FoundationSk;

use App\Models\{FoundationSkDocument, FoundationSkNumberSetting, FoundationSkTemplate, User};
use App\Services\FoundationSkGenerationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FoundationSkGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(User::ROLE_ADMIN_INDUK);
        $this->admin->givePermissionTo('sk-yayasan.manage');
    }

    private function template(): FoundationSkTemplate
    {
        return FoundationSkTemplate::create([
            'name' => 'Template', 'slug' => 'template-'.uniqid(), 'paper_size' => 'A4', 'orientation' => 'portrait',
            'html_template' => 'Nomor {{nomor_sk}} untuk {{nama_lengkap}}', 'content' => 'Nomor {{nomor_sk}} untuk {{nama_lengkap}}', 'is_active' => true,
        ]);
    }

    private function setting(array $override = []): FoundationSkNumberSetting
    {
        return FoundationSkNumberSetting::create($override + [
            'periode' => '2026/2027', 'nomor_pattern' => '{{nomor_urut}}/SK', 'nomor_awal' => 1, 'nomor_berikutnya' => 1,
            'digit_nomor' => 4, 'nomor_text' => 'SK', 'is_active' => true,
        ]);
    }

    public function test_generates_documents_with_sequential_numbers_in_one_pass(): void
    {
        $setting = $this->setting();
        $result = app(FoundationSkGenerationService::class)->generate($this->template(), User::factory()->count(2)->create(), '2026/2027', $this->admin);

        $this->assertCount(2, $result['created']);
        $this->assertSame([], $result['skipped']);
        $this->assertSame(3, $setting->fresh()->nomor_berikutnya);
        $this->assertDatabaseCount('foundation_sk_documents', 2);
        foreach ($result['created'] as $doc) {
            $this->assertSame('generated', $doc->source_type);
            $this->assertSame(2026, $doc->tahun_sk);
            Storage::disk('documents')->assertExists($doc->file_path);
            $this->assertStringStartsWith('%PDF-', Storage::disk('documents')->get($doc->file_path));
        }
    }

    public function test_failure_midway_rolls_back_counter_documents_and_files(): void
    {
        $setting = $this->setting(['nomor_akhir' => 1]);

        try {
            app(FoundationSkGenerationService::class)->generate($this->template(), User::factory()->count(2)->create(), '2026/2027', $this->admin);
            $this->fail('Rentang nomor habis seharusnya menggagalkan seluruh proses.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('sudah habis', $e->getMessage());
        }

        $this->assertSame(1, $setting->fresh()->nomor_berikutnya);
        $this->assertDatabaseCount('foundation_sk_documents', 0);
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_existing_document_is_skipped_unless_replace_is_requested(): void
    {
        $this->setting();
        $template = $this->template();
        $user = User::factory()->create();
        $service = app(FoundationSkGenerationService::class);

        $first = $service->generate($template, [$user], '2026/2027', $this->admin)['created'][0];
        $again = $service->generate($template, [$user], '2026/2027', $this->admin);
        $this->assertSame([], $again['created']);
        $this->assertCount(1, $again['skipped']);
        $this->assertSame(2, FoundationSkNumberSetting::first()->nomor_berikutnya);

        $replaced = $service->generate($template, [$user], '2026/2027', $this->admin, replaceExisting: true)['created'][0];
        $this->assertDatabaseCount('foundation_sk_documents', 1);
        $this->assertNotSame($first->file_path, $replaced->file_path);
        Storage::disk('documents')->assertMissing($first->file_path);
        Storage::disk('documents')->assertExists($replaced->file_path);
    }

    public function test_number_target_is_enforced_and_nothing_changes_when_user_not_allowed(): void
    {
        $allowed = User::factory()->create();
        $other = User::factory()->create();
        $setting = $this->setting(['user_ids' => [$allowed->id]]);

        $this->expectException(\RuntimeException::class);
        try {
            app(FoundationSkGenerationService::class)->generate($this->template(), [$allowed, $other], '2026/2027', $this->admin);
        } finally {
            $this->assertSame(1, $setting->fresh()->nomor_berikutnya);
            $this->assertDatabaseCount('foundation_sk_documents', 0);
        }
    }

    public function test_only_admin_induk_with_manage_permission_can_generate(): void
    {
        $this->setting();
        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);

        $this->expectException(HttpException::class);
        app(FoundationSkGenerationService::class)->generate($this->template(), [User::factory()->create()], '2026/2027', $schoolAdmin);
    }

    public function test_teacher_can_view_own_document_but_not_others(): void
    {
        $this->setting();
        $teacher = User::factory()->create();
        $other = User::factory()->create();
        $doc = app(FoundationSkGenerationService::class)->generate($this->template(), [$teacher], '2026/2027', $this->admin)['created'][0];

        $this->assertTrue($teacher->can('view', $doc));
        $this->assertFalse($other->can('view', $doc));
        $this->assertInstanceOf(FoundationSkDocument::class, $doc);
    }
}
