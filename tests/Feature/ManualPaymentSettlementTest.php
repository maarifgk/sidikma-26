<?php

namespace Tests\Feature;

use App\Models\Foundation;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\User;
use App\Services\Payments\ManualPaymentSettlementService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ManualPaymentSettlementTest extends TestCase
{
    use RefreshDatabase;

    private PaymentInvoice $invoice;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(User::ROLE_ADMIN_INDUK);
        $foundation = Foundation::query()->create(['name' => Foundation::APPLICATION_NAME, 'code' => Foundation::APPLICATION_CODE, 'is_active' => true]);
        $school = School::query()->create(['foundation_id' => $foundation->id, 'name' => 'Madrasah Manual Test', 'npsn' => '88888888', 'school_level' => 'MI', 'is_active' => true]);
        $this->invoice = PaymentInvoice::query()->create([
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'user_id' => $this->admin->id,
            'invoice_number' => 'INV-MANUAL-TEST',
            'academic_year' => '2026/2027',
            'description' => 'IURAN Januari',
            'amount' => 100000,
            'status' => PaymentInvoice::STATUS_UNPAID,
        ]);
    }

    public function test_verified_partial_and_final_manual_payments_are_idempotent(): void
    {
        $service = app(ManualPaymentSettlementService::class);
        $base = ['payment_date' => '2026-12-17', 'payment_method' => PaymentInvoice::METHOD_TRANSFER, 'receipt_path' => 'manual/test.pdf', 'note' => 'Diverifikasi Admin Induk.'];

        $first = $service->confirm($this->invoice, $this->admin, $base + ['amount' => 40000, 'reference' => 'REF-001']);
        $this->assertSame(PaymentTransaction::STATUS_PAID, $first->status);
        $this->assertSame(PaymentInvoice::STATUS_UNPAID, $this->invoice->refresh()->status);

        $second = $service->confirm($this->invoice, $this->admin, $base + ['amount' => 60000, 'reference' => 'REF-002']);
        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertSame(2, $this->invoice->transactions()->count());
        $this->assertSame(100000.0, (float) $this->invoice->transactions()->sum('amount'));

        $this->expectException(ValidationException::class);
        $service->confirm($this->invoice, $this->admin, $base + ['amount' => 1, 'reference' => 'REF-003']);
    }

    public function test_manual_payment_rejects_overpayment_and_duplicate_reference(): void
    {
        $service = app(ManualPaymentSettlementService::class);
        $data = ['amount' => 100001, 'payment_date' => '2026-12-17', 'payment_method' => PaymentInvoice::METHOD_QRIS, 'reference' => 'REF-DUP', 'receipt_path' => 'manual/test.pdf', 'note' => 'Validasi.'];

        $this->expectException(ValidationException::class);
        $service->confirm($this->invoice, $this->admin, $data);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_non_admin_cannot_confirm_manual_payment(): void
    {
        $user = User::factory()->create();
        $service = app(ManualPaymentSettlementService::class);

        $this->expectException(ValidationException::class);
        $service->confirm($this->invoice, $user, [
            'amount' => 100000,
            'payment_date' => '2026-12-17',
            'payment_method' => PaymentInvoice::METHOD_TRANSFER,
            'reference' => 'REF-NONADMIN',
            'receipt_path' => 'manual/test.pdf',
            'note' => 'Tidak berwenang.',
        ]);
    }
}
