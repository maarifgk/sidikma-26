<?php

namespace Tests\Feature;

use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\Foundation;
use App\Models\EducatorRecap;
use App\Models\Membership;
use App\Models\PaymentFeeItem;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SchoolInvoiceResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $schoolAdmin;

    private Foundation $foundation;

    private School $school;

    private School $otherSchool;

    private PaymentInvoice $paidInvoice;

    private PaymentInvoice $unpaidInvoice;

    private PaymentInvoice $otherInvoice;

    protected function setUp(): void
    {
        parent::setUp();

        filament()->setCurrentPanel(filament()->getPanel('app'));
        $this->seed(RolePermissionSeeder::class);

        $this->foundation = Foundation::query()->create([
            'name' => Foundation::APPLICATION_NAME,
            'code' => Foundation::APPLICATION_CODE,
            'is_active' => true,
        ]);
        $this->school = School::query()->create([
            'foundation_id' => $this->foundation->getKey(),
            'name' => 'MI Sekolah Admin',
            'npsn' => '12345678',
            'school_level' => 'MI',
            'is_active' => true,
        ]);
        $this->otherSchool = School::query()->create([
            'foundation_id' => $this->foundation->getKey(),
            'name' => 'MI Sekolah Lain',
            'npsn' => '87654321',
            'school_level' => 'MI',
            'is_active' => true,
        ]);

        $this->schoolAdmin = User::factory()->create([
            'name' => 'Admin MI Sekolah',
            'is_active' => true,
        ]);
        $this->schoolAdmin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);
        Membership::query()->create([
            'user_id' => $this->schoolAdmin->getKey(),
            'foundation_id' => $this->foundation->getKey(),
            'school_id' => $this->school->getKey(),
            'status' => 'active',
        ]);
        $this->actingAs($this->schoolAdmin);

        $this->paidInvoice = $this->invoice($this->school, 'INV-SCHOOL-PAID', 100000, PaymentInvoice::STATUS_PAID, '2026-08-10 08:00:00');
        $this->unpaidInvoice = $this->invoice($this->school, 'INV-SCHOOL-UNPAID', 200000, PaymentInvoice::STATUS_UNPAID);
        $this->otherInvoice = $this->invoice($this->otherSchool, 'INV-OTHER-SCHOOL', 999000, PaymentInvoice::STATUS_UNPAID);
    }

    public function test_school_admin_sees_scoped_invoice_table_and_amount_summary(): void
    {
        Livewire::test(ListSchoolInvoices::class)
            ->assertCanSeeTableRecords([$this->paidInvoice, $this->unpaidInvoice])
            ->assertCanNotSeeTableRecords([$this->otherInvoice])
            ->assertTableActionVisible('pay', $this->unpaidInvoice)
            ->assertTableActionHidden('pay', $this->paidInvoice)
            ->assertTableActionVisible('downloadProof', $this->paidInvoice)
            ->assertTableActionVisible('downloadProof', $this->unpaidInvoice);

        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('MI Sekolah Admin')
            ->assertSee('Rp 300.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 200.000')
            ->assertSee('INV-SCHOOL-PAID')
            ->assertSee('INV-SCHOOL-UNPAID')
            ->assertSee('Download Bukti Pembayaran')
            ->assertDontSee('INV-OTHER-SCHOOL');
    }

    public function test_school_admin_can_view_own_invoice_but_not_another_school_invoice(): void
    {
        $this->get(SchoolInvoiceResource::getUrl(
            'view',
            ['record' => $this->paidInvoice],
            panel: 'app',
            isAbsolute: false,
        ))
            ->assertOk()
            ->assertSee('Detail Rincian Tagihan')
            ->assertSee('Lunas')
            ->assertSee('INV-SCHOOL-PAID')
            ->assertSee('Rincian Pembayaran IURAN')
            ->assertSee('Data komponen IURAN pada Info Pembayaran belum tersedia')
            ->assertSee('Kembali')
            ->assertSee('Download Bukti Pembayaran');

        $this->get(SchoolInvoiceResource::getUrl(
            'view',
            ['record' => $this->otherInvoice],
            panel: 'app',
            isAbsolute: false,
        ))->assertNotFound();
    }

    public function test_invoice_menu_is_available_to_school_admin(): void
    {
        $this->assertContains(SchoolInvoiceResource::class, filament()->getPanel('app')->getResources());
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('filament.app.resources.school-invoices.index'));

        $items = collect(filament()->getNavigation())
            ->flatMap(fn ($group) => $group->getItems())
            ->filter(fn ($item) => $item->getLabel() === 'Invoice');

        $this->assertCount(1, $items);
        $this->assertSame('PAYMENT', $items->first()->getGroup());
        $this->assertSame(SchoolInvoiceResource::getUrl(panel: 'app'), $items->first()->getUrl());

        $this->get('/app')
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee('/app/school-invoices');
    }

    public function test_teacher_cannot_see_or_open_school_invoice_menu(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(User::ROLE_GURU_PEGAWAI);
        $this->actingAs($teacher);

        $items = collect(filament()->getNavigation())
            ->flatMap(fn ($group) => $group->getItems());

        $this->assertFalse($items->contains(fn ($item) => $item->getLabel() === 'Invoice'));
        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertForbidden();
    }

    public function test_payment_information_is_dynamic_and_read_only_for_school_admin(): void
    {
        $items = PaymentFeeItem::ensureDefaults($this->foundation);
        $items->firstOrFail()->update([
            'label' => 'Iuran Tenaga Pendidik Terbaru',
            'amount' => 27500,
        ]);

        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Informasi Pembayaran Aplikasi SIDIKMA')
            ->assertSee('Iuran Tenaga Pendidik Terbaru')
            ->assertSee('Rp 27.500')
            ->assertDontSee('Simpan Perubahan')
            ->assertDontSee('Tambah Kolom');
    }

    public function test_invoice_status_changes_from_payment_data_are_reflected_in_table_and_summary(): void
    {
        Livewire::test(ListSchoolInvoices::class)
            ->assertCanSeeTableRecords([$this->paidInvoice, $this->unpaidInvoice])
            ->assertCanNotSeeTableRecords([$this->otherInvoice]);

        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 200.000');

        $this->unpaidInvoice->update([
            'status' => PaymentInvoice::STATUS_PAID,
            'paid_at' => '2026-08-20 10:00:00',
        ]);

        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Rp 300.000')
            ->assertSee('Rp 0');

        Livewire::test(ListSchoolInvoices::class)
            ->assertCanSeeTableRecords([$this->paidInvoice, $this->unpaidInvoice])
            ->assertCanNotSeeTableRecords([$this->otherInvoice]);

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->unpaidInvoice->fresh()->status);
    }

    public function test_iuran_periods_are_dynamic_sorted_and_scoped_without_duplicate_period_totals(): void
    {
        $this->paidInvoice->update(['due_date' => '2026-08-10']);
        $this->unpaidInvoice->update(['due_date' => '2025-05-10']);
        $this->otherInvoice->update(['due_date' => '2026-08-11']);
        $samePeriodInvoice = $this->invoice($this->school, 'INV-SCHOOL-SAME-PERIOD', 50000, PaymentInvoice::STATUS_UNPAID, null);
        $samePeriodInvoice->update(['due_date' => '2026-08-20']);

        $this->get(SchoolInvoiceResource::getUrl(panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('2025/2026')
            ->assertSee('JULI - DESEMBER 2026')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 50.000')
            ->assertSee('INV-SCHOOL-SAME-PERIOD')
            ->assertDontSee('INV-OTHER-SCHOOL');
    }

    public function test_paid_and_unpaid_invoice_show_receipt_download_when_allowed(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->paidInvoice->getKey(),
            'user_id' => $this->schoolAdmin->getKey(),
            'school_id' => $this->school->getKey(),
            'legacy_payment_id' => 'legacy-paid-1',
            'amount' => $this->paidInvoice->amount,
            'payment_method' => PaymentInvoice::METHOD_QRIS,
            'status' => PaymentTransaction::STATUS_PAID,
            'receipt_url' => 'https://example.test/receipts/INV-SCHOOL-PAID',
            'transacted_at' => '2026-08-10 08:00:00',
        ]);

        $this->get(SchoolInvoiceResource::getUrl('view', ['record' => $this->paidInvoice], panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Download Bukti Pembayaran')
            ->assertSee(route('school-invoices.proof', $this->paidInvoice));

        $this->get(SchoolInvoiceResource::getUrl('view', ['record' => $this->unpaidInvoice], panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Download Bukti Pembayaran')
            ->assertSee(route('school-invoices.proof', $this->unpaidInvoice));
    }

    public function test_paid_and_unpaid_invoice_proof_pdf_is_available_for_scoped_invoice(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->paidInvoice->getKey(),
            'user_id' => $this->schoolAdmin->getKey(),
            'school_id' => $this->school->getKey(),
            'legacy_payment_id' => 'legacy-paid-proof-1',
            'amount' => $this->paidInvoice->amount,
            'payment_method' => PaymentInvoice::METHOD_QRIS,
            'status' => PaymentTransaction::STATUS_PAID,
            'transacted_at' => '2026-08-10 08:00:00',
        ]);

        $response = $this->get(route('school-invoices.proof', $this->paidInvoice));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $unpaidResponse = $this->get(route('school-invoices.proof', $this->unpaidInvoice));

        $unpaidResponse->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $unpaidResponse->getContent());

        $this->get(route('school-invoices.proof', $this->otherInvoice))
            ->assertForbidden();
    }

    public function test_user_without_school_admin_role_cannot_download_invoice_proof(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->get(route('school-invoices.proof', $this->unpaidInvoice))
            ->assertForbidden();
    }

    public function test_partial_invoice_proof_renders_paid_transaction_amount_and_status(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->unpaidInvoice->getKey(),
            'user_id' => $this->schoolAdmin->getKey(),
            'school_id' => $this->school->getKey(),
            'legacy_payment_id' => 'legacy-partial-proof-1',
            'amount' => 100000,
            'payment_method' => PaymentInvoice::METHOD_QRIS,
            'status' => PaymentTransaction::STATUS_PAID,
            'transacted_at' => '2026-08-10 08:00:00',
        ]);

        $response = $this->get(route('school-invoices.proof', $this->unpaidInvoice));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_paid_invoice_proof_accepts_multiple_paid_transactions(): void
    {
        foreach ([100000, 50000] as $index => $amount) {
            PaymentTransaction::query()->create([
                'payment_invoice_id' => $this->paidInvoice->getKey(),
                'user_id' => $this->schoolAdmin->getKey(),
                'school_id' => $this->school->getKey(),
                'legacy_payment_id' => 'legacy-multi-proof-'.$index,
                'amount' => $amount,
                'payment_method' => PaymentInvoice::METHOD_QRIS,
                'status' => PaymentTransaction::STATUS_PAID,
                'transacted_at' => '2026-08-10 08:0'.$index.':00',
            ]);
        }

        $response = $this->get(route('school-invoices.proof', $this->paidInvoice));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_iuran_detail_maps_current_fee_guidance_to_school_institutional_data_without_changing_invoice(): void
    {
        PaymentFeeItem::query()->create([
            'foundation_id' => $this->foundation->getKey(),
            'section' => PaymentFeeItem::SECTION_DUES,
            'label' => 'Peserta Didik',
            'amount' => 1000,
            'sort_order' => 1,
        ]);
        PaymentFeeItem::query()->create([
            'foundation_id' => $this->foundation->getKey(),
            'section' => PaymentFeeItem::SECTION_DUES,
            'label' => 'Guru Tetap Yayasan Non Sertifikasi',
            'amount' => 4000,
            'sort_order' => 2,
        ]);
        PaymentFeeItem::query()->create([
            'foundation_id' => $this->foundation->getKey(),
            'section' => PaymentFeeItem::SECTION_DUES,
            'label' => 'Guru Tetap Yayasan Sertifikasi Inpassing',
            'amount' => 12000,
            'sort_order' => 3,
        ]);
        StudentEnrollment::query()->create([
            'school_id' => $this->school->getKey(),
            'academic_year' => '2026/2027',
            'k1' => 10,
            'k2' => 14,
        ]);
        EducatorRecap::query()->create([
            'school_id' => $this->school->getKey(),
            'academic_year' => '2026/2027',
            'foundation_certified_inpassing' => 8,
            'foundation_uncertified' => 4,
        ]);

        $this->get(SchoolInvoiceResource::getUrl('view', ['record' => $this->unpaidInvoice], panel: 'app', isAbsolute: false))
            ->assertOk()
            ->assertSee('Komponen bersumber dari Info Pembayaran dan Data Kelembagaan tahun ajaran 2026/2027.')
            ->assertSee('Peserta Didik')
            ->assertSee('Guru Tetap Yayasan Non Sertifikasi')
            ->assertSee('Guru Tetap Yayasan Sertifikasi Inpassing')
            ->assertSee('24')
            ->assertSee('Rp 24.000')
            ->assertSee('Rp 16.000')
            ->assertSee('Rp 96.000')
            ->assertSee('Rp 136.000')
            ->assertSee('Rp 64.000')
            ->assertSee('Nominal invoice resmi tidak diubah.');

        $this->assertSame(200000.0, (float) $this->unpaidInvoice->fresh()->amount);
    }

    private function invoice(School $school, string $number, int $amount, string $status, ?string $paidAt = null): PaymentInvoice
    {
        return PaymentInvoice::query()->create([
            'foundation_id' => $school->foundation_id,
            'school_id' => $school->getKey(),
            'academic_year' => '2026/2027',
            'invoice_number' => $number,
            'description' => 'Iuran Sekolah',
            'amount' => $amount,
            'status' => $status,
            'payment_method' => PaymentInvoice::METHOD_QRIS,
            'paid_at' => $paidAt,
        ]);
    }
}
