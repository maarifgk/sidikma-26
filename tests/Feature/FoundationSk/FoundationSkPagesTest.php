<?php

namespace Tests\Feature\FoundationSk;

use App\Filament\Admin\Pages\{FoundationSkDashboard, FoundationSkGenerate};
use App\Filament\Resources\FoundationSkDocuments\Pages\ListFoundationSkDocuments;
use App\Filament\Resources\FoundationSkNumberSettings\Pages\ListFoundationSkNumberSettings;
use App\Filament\Resources\FoundationSkTemplates\Pages\ListFoundationSkTemplates;
use App\Models\{FoundationSkNumberSetting, FoundationSkTemplate, User};
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FoundationSkPagesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole(User::ROLE_ADMIN_INDUK);
        $admin->givePermissionTo(['sk-yayasan.view', 'sk-yayasan.manage']);

        return $admin;
    }

    public function test_all_sk_yayasan_pages_render_with_workflow_steps(): void
    {
        $this->actingAs($this->admin());
        FoundationSkTemplate::create(['name' => 'Template Uji', 'slug' => 'template-uji', 'paper_size' => 'A4', 'orientation' => 'portrait', 'html_template' => 'x', 'content' => 'x', 'is_active' => true]);
        FoundationSkNumberSetting::create(['periode' => '2026/2027', 'nomor_pattern' => '{{nomor_urut}}/SK', 'nomor_awal' => 1, 'nomor_berikutnya' => 1, 'digit_nomor' => 4, 'is_active' => true]);

        Livewire::test(FoundationSkDashboard::class)->assertOk()->assertSee('Alur SK Yayasan', false)->assertSee('Dokumen terbaru');
        Livewire::test(FoundationSkGenerate::class)->assertOk()->assertSee('Ringkasan sebelum generate')->assertSee('Template Uji');
        Livewire::test(ListFoundationSkTemplates::class)->assertOk();
        Livewire::test(ListFoundationSkNumberSettings::class)->assertOk();
        Livewire::test(ListFoundationSkDocuments::class)->assertOk();
    }

    public function test_generate_page_requires_target_and_creates_nothing_without_it(): void
    {
        $this->actingAs($this->admin());
        FoundationSkTemplate::create(['name' => 'T', 'slug' => 't', 'paper_size' => 'A4', 'orientation' => 'portrait', 'html_template' => 'x', 'content' => 'x', 'is_active' => true]);
        FoundationSkNumberSetting::create(['periode' => '2026/2027', 'nomor_pattern' => '{{nomor_urut}}/SK', 'nomor_awal' => 1, 'nomor_berikutnya' => 1, 'digit_nomor' => 4, 'is_active' => true]);

        Livewire::test(FoundationSkGenerate::class)->call('generate')->assertHasErrors(['schoolId']);
        $this->assertDatabaseCount('foundation_sk_documents', 0);
        $this->assertSame(1, FoundationSkNumberSetting::first()->nomor_berikutnya);
    }

    public function test_school_admin_cannot_open_generate_page(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);
        $this->actingAs($schoolAdmin);

        $this->assertFalse(FoundationSkGenerate::canAccess());
    }
}
