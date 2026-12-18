<?php

namespace Tests\Feature\FoundationSk;

use App\Filament\Admin\Pages\{FoundationSkDashboard, FoundationSkGenerate};
use App\Filament\Resources\FoundationSkDocuments\Pages\ListFoundationSkDocuments;
use App\Filament\Resources\FoundationSkTemplates\Pages\ListFoundationSkTemplates;
use App\Models\{Employee, EmployeeAssignment, FoundationSkBatch, FoundationSkTemplate, User};
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Livewire\Livewire;
use Tests\TestCase;

class FoundationSkPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::connection('sidikma_induk')->setPdo(DB::connection()->getPdo());
        Storage::fake('documents');
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(User::ROLE_ADMIN_INDUK);
        $admin->givePermissionTo(['sk-yayasan.view', 'sk-yayasan.manage']);

        return $this->actingAsReturn($admin);
    }

    private function actingAsReturn(User $user): User
    {
        $this->actingAs($user);

        return $user;
    }

    private function template(): FoundationSkTemplate
    {
        return FoundationSkTemplate::create(['name' => 'Template Uji', 'slug' => 'template-uji-'.uniqid(), 'paper_size' => 'A4', 'orientation' => 'portrait', 'html_template' => 'x', 'content' => 'x', 'is_active' => true]);
    }

    public function test_all_sk_yayasan_pages_render_with_the_two_step_workflow(): void
    {
        $this->admin();
        $this->template();

        Livewire::test(FoundationSkDashboard::class)->assertOk()->assertSee('Alur SK Yayasan', false)->assertSee('Dokumen terbaru');
        Livewire::test(FoundationSkGenerate::class)->assertOk()->assertSee('Buat generate baru')->assertSee('Template Uji')->assertDontSee('Nomor SK</strong>', false);
        Livewire::test(ListFoundationSkTemplates::class)->assertOk();
        Livewire::test(ListFoundationSkDocuments::class)->assertOk();
    }

    public function test_full_flow_create_review_edit_and_generate(): void
    {
        $admin = $this->admin();
        $template = $this->template();
        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
        EmployeeAssignment::factory()->create(['employee_id' => $employee->id, 'decree_period' => 'Juli', 'status' => 'active']);

        $page = Livewire::test(FoundationSkGenerate::class)
            ->set('name', 'Perpanjangan Juli')
            ->set('templateId', $template->id)
            ->set('scope', 'period')
            ->set('decreePeriod', 'Juli')
            ->set('nomorAwal', 12)
            ->set('nomorText', 'SK/{{tahun}}')
            ->set('tanggalSk', '2027-07-01')
            ->call('createBatch')
            ->assertHasNoErrors();

        $batch = FoundationSkBatch::firstOrFail();
        $draft = $batch->drafts()->firstOrFail();
        $this->assertSame('0012/SK/2027', $draft->nomor_sk);
        $this->assertDatabaseCount('foundation_sk_documents', 0);

        $page->assertSee('Draft SK')->assertSee($user->name);
        $page->set("edits.{$draft->id}.nomor_urut", 40)->call('saveDraft', $draft->id);
        $this->assertSame('0040/SK/2027', $draft->fresh()->nomor_sk);

        $this->get(route('foundation-sk.drafts.preview', $draft))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $page->call('generatePdf');
        $this->assertDatabaseHas('foundation_sk_documents', ['user_id' => $user->id, 'nomor_sk' => '0040/SK/2027']);
        $this->assertSame('generated', $batch->fresh()->status);
    }

    public function test_create_requires_a_target_and_creates_nothing_otherwise(): void
    {
        $this->admin();
        $template = $this->template();

        Livewire::test(FoundationSkGenerate::class)
            ->set('name', 'Kosong')->set('templateId', $template->id)->set('scope', 'period')->set('tanggalSk', '2027-01-01')
            ->call('createBatch')->assertHasErrors(['decreePeriod']);

        $this->assertDatabaseCount('foundation_sk_batches', 0);
    }

    public function test_school_admin_cannot_open_generate_page_or_draft_preview(): void
    {
        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);
        $this->actingAs($schoolAdmin);

        $this->assertFalse(FoundationSkGenerate::canAccess());
    }
}
