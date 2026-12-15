<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Foundation;
use App\Models\Membership;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * REC-11 / RCA-009 / DEF-REC11-PREVIEW-001
 *
 * Stable, non-production data for the local SIDIKMA 6B preview only.
 */
class PreviewSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $foundation = Foundation::query()->create([
            'name' => 'Yayasan Preview SIDIKMA',
            'code' => 'YYS-PREVIEW-6B',
            'address' => 'Alamat contoh preview lokal',
            'phone' => '0274000000',
            'email' => 'preview@example.test',
            'is_active' => true,
        ]);

        $school = School::query()->create([
            'foundation_id' => $foundation->id,
            'name' => 'MI Preview SIDIKMA',
            'npsn' => '90000001',
            'school_level' => 'MI',
            'address' => 'Jl. Preview Lokal No. 6B',
            'phone' => '0274000001',
            'email' => 'sekolah.preview@example.test',
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin Preview SIDIKMA',
            'email' => 'preview.admin@example.test',
            'password' => Hash::make('PreviewAdmin!2026'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $admin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);

        Membership::query()->create([
            'user_id' => $admin->id,
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'status' => 'active',
            'start_date' => '2025-01-01',
        ]);

        $teacherUser = User::query()->create([
            'name' => 'Guru Preview SIDIKMA',
            'email' => 'preview.teacher@example.test',
            'password' => Hash::make('PreviewTeacher!2026'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $teacherUser->assignRole(User::ROLE_GURU_PEGAWAI);

        Membership::query()->create([
            'user_id' => $teacherUser->id,
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'status' => 'active',
            'start_date' => '2025-01-01',
        ]);

        $teacher = Employee::query()->create([
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'user_id' => $teacherUser->id,
            'employee_code' => 'GURU-PREVIEW-001',
            'name' => 'Guru Preview SIDIKMA',
            'nik' => '3471000000000001',
            'employee_type' => Employee::TYPE_GURU,
            'employment_status' => 'GTY',
            'gender' => Employee::GENDER_FEMALE,
            'birth_place' => 'Gunungkidul',
            'birth_date' => '1990-01-01',
            'phone' => '081200000001',
            'email' => 'preview.teacher@example.test',
            'address' => 'Alamat guru preview lokal',
            'is_active' => true,
        ]);

        $paid = $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2025',
            'invoice_number' => 'INV-PREVIEW-2025-01-06',
            'description' => 'Iuran Januari-Juni 2025',
            'amount' => 600000,
            'status' => PaymentInvoice::STATUS_PAID,
            'payment_method' => PaymentInvoice::METHOD_TRANSFER,
            'due_date' => '2025-06-30',
            'paid_at' => '2025-06-15 10:00:00',
        ]);
        $this->paidTransaction($paid, $foundation, $school, $teacherUser, 600000, 'PREVIEW-PAY-PAID');

        $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2025',
            'invoice_number' => 'INV-PREVIEW-2025-07-12',
            'description' => 'Iuran Juli-Desember 2025',
            'amount' => 600000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => null,
            'due_date' => '2025-12-31',
            'paid_at' => null,
        ]);

        $partial = $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2026',
            'invoice_number' => 'INV-PREVIEW-2026-01-06',
            'description' => 'Iuran Januari-Juni 2026',
            'amount' => 600000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => PaymentInvoice::METHOD_CASH,
            'due_date' => '2026-06-30',
            'paid_at' => null,
        ]);
        $this->paidTransaction($partial, $foundation, $school, $teacherUser, 250000, 'PREVIEW-PAY-PARTIAL');

        $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2026',
            'invoice_number' => 'INV-PREVIEW-NO-DUE',
            'description' => 'Iuran Historis Tanpa Due Date',
            'amount' => 150000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => null,
            'due_date' => null,
            'paid_at' => null,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function invoice(Foundation $foundation, School $school, Employee $teacher, User $user, array $attributes): PaymentInvoice
    {
        return PaymentInvoice::query()->create(array_merge([
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'employee_id' => $teacher->id,
            'user_id' => $user->id,
            'notes' => 'Fixture preview SIDIKMA 6B; bukan data produksi.',
        ], $attributes));
    }

    private function paidTransaction(PaymentInvoice $invoice, Foundation $foundation, School $school, User $user, int $amount, string $reference): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'school_id' => $school->id,
            'legacy_payment_id' => $invoice->id + 10000,
            'gateway_order_id' => $reference,
            'amount' => $amount,
            'payment_method' => PaymentInvoice::METHOD_TRANSFER,
            'status' => PaymentTransaction::STATUS_PAID,
            'transacted_at' => $invoice->paid_at ?? now(),
            'legacy_snapshot' => ['source' => 'preview_fixture', 'foundation_id' => $foundation->id],
        ]);
    }
}
