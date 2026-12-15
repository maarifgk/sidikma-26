<?php

namespace Database\Seeders;

use App\Models\EducatorRecap;
use App\Models\Employee;
use App\Models\Foundation;
use App\Models\Membership;
use App\Models\PaymentFeeItem;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * REC-11 / RCA-009 / DEF-REC11-PREVIEW-001
 *
 * Stable, non-production data for the local SIDIKMA 6B preview only.
 */
class PreviewSeeder extends Seeder
{
    private const PREVIEW_FOUNDATION_CODE = 'YYS-PREVIEW-6B';

    private const PREVIEW_DATABASE_ENV = 'SIDIKMA_PREVIEW_DB_PATH';

    public function run(): void
    {
        $this->assertPreviewEnvironment();
        $this->call(RolePermissionSeeder::class);

        $foundation = Foundation::query()->updateOrCreate(
            ['code' => self::PREVIEW_FOUNDATION_CODE],
            [
                'name' => 'Yayasan Preview SIDIKMA',
                'address' => 'Alamat contoh preview lokal',
                'phone' => '0274000000',
                'email' => 'preview@example.test',
                'is_active' => true,
            ],
        );

        $school = School::query()->updateOrCreate(
            ['npsn' => '90000001'],
            [
                'foundation_id' => $foundation->id,
                'name' => 'MI Preview SIDIKMA',
                'school_level' => 'MI',
                'address' => 'Jl. Preview Lokal No. 6B',
                'phone' => '0274000001',
                'email' => 'sekolah.preview@example.test',
                'is_active' => true,
            ],
        );

        $admin = User::query()->updateOrCreate(
            ['email' => 'preview.admin@example.test'],
            [
                'name' => 'Admin Preview SIDIKMA',
                'password' => Hash::make('PreviewAdmin!2026'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $admin->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);

        Membership::query()->updateOrCreate(
            ['user_id' => $admin->id, 'school_id' => $school->id],
            [
                'foundation_id' => $foundation->id,
                'status' => 'active',
                'start_date' => '2025-01-01',
            ],
        );

        $teacherUser = User::query()->updateOrCreate(
            ['email' => 'preview.teacher@example.test'],
            [
                'name' => 'Guru Preview SIDIKMA',
                'password' => Hash::make('PreviewTeacher!2026'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $teacherUser->assignRole(User::ROLE_GURU_PEGAWAI);

        Membership::query()->updateOrCreate(
            ['user_id' => $teacherUser->id, 'school_id' => $school->id],
            [
                'foundation_id' => $foundation->id,
                'status' => 'active',
                'start_date' => '2025-01-01',
            ],
        );

        $teacher = Employee::query()->updateOrCreate(
            ['employee_code' => 'GURU-PREVIEW-001'],
            [
                'foundation_id' => $foundation->id,
                'school_id' => $school->id,
                'user_id' => $teacherUser->id,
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
            ],
        );

        $this->seedFeeItems($foundation);
        $this->seedInstitutionalSnapshots($school, $admin);

        $paid = $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2024/2025',
            'invoice_number' => 'INV-PREVIEW-2025-01-06',
            'description' => 'Iuran Januari-Juni 2025',
            'amount' => 139000,
            'status' => PaymentInvoice::STATUS_PAID,
            'payment_method' => PaymentInvoice::METHOD_TRANSFER,
            'due_date' => '2025-06-30',
            'paid_at' => '2025-06-15 10:00:00',
        ]);
        $this->paidTransaction($paid, $foundation, $school, $teacherUser, 139000, 'PREVIEW-PAY-PAID');

        $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2024/2025',
            'invoice_number' => 'INV-PREVIEW-2025-07-12',
            'description' => 'Iuran Juli-Desember 2025',
            'amount' => 139000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => null,
            'due_date' => '2025-12-31',
            'paid_at' => null,
        ]);

        $partial = $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2025/2026',
            'invoice_number' => 'INV-PREVIEW-2026-01-06',
            'description' => 'Iuran Januari-Juni 2026',
            'amount' => 149000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => PaymentInvoice::METHOD_CASH,
            'due_date' => '2026-06-30',
            'paid_at' => null,
        ]);
        $this->paidTransaction($partial, $foundation, $school, $teacherUser, 50000, 'PREVIEW-PAY-PARTIAL');

        $this->invoice($foundation, $school, $teacher, $teacherUser, [
            'academic_year' => '2023/2024',
            'invoice_number' => 'INV-PREVIEW-HISTORICAL-NO-COMPONENT',
            'description' => 'Iuran Historis Tanpa Rincian Komponen',
            'amount' => 120000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => null,
            'due_date' => null,
            'paid_at' => null,
        ]);
    }

    private function assertPreviewEnvironment(): void
    {
        if (! app()->environment('preview') || (string) env('APP_ENV') !== 'preview') {
            throw new RuntimeException('PreviewSeeder hanya boleh dijalankan dengan APP_ENV=preview.');
        }

        $databasePath = trim((string) env(self::PREVIEW_DATABASE_ENV));
        if ($databasePath === '' || ! is_file($databasePath)) {
            throw new RuntimeException('PreviewSeeder membutuhkan SIDIKMA_PREVIEW_DB_PATH yang menunjuk ke file SQLite preview.');
        }

        $expectedPath = $this->normalizePath($databasePath);
        $connectionNames = ['sqlite', 'sidikma_induk', 'mysql_sidikma'];

        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('PreviewSeeder dibatalkan: koneksi default bukan SQLite.');
        }

        foreach ($connectionNames as $connectionName) {
            $connection = config('database.connections.'.$connectionName, []);
            $configuredPath = $this->normalizePath((string) ($connection['database'] ?? ''));

            if (($connection['driver'] ?? null) !== 'sqlite' || $configuredPath !== $expectedPath || filled($connection['url'] ?? null)) {
                throw new RuntimeException('PreviewSeeder dibatalkan: koneksi '.$connectionName.' tidak terisolasi ke SQLite preview.');
            }

            $database = DB::connection($connectionName);
            if ($database->getDriverName() !== 'sqlite' || $this->normalizePath((string) $database->getDatabaseName()) !== $expectedPath) {
                throw new RuntimeException('PreviewSeeder dibatalkan: koneksi efektif '.$connectionName.' tidak menuju database preview.');
            }
        }

        if ((string) env('MIDTRANS_SERVER_KEY') !== ''
            || (string) env('MIDTRANS_CLIENT_KEY') !== ''
            || filter_var(env('MIDTRANS_IS_PRODUCTION'), FILTER_VALIDATE_BOOLEAN)
            || filter_var(env('SIDIKMA_PREVIEW_EXTERNAL_API_DISABLED'), FILTER_VALIDATE_BOOLEAN) !== true) {
            throw new RuntimeException('PreviewSeeder dibatalkan: Midtrans atau API eksternal belum dinonaktifkan untuk preview.');
        }

        if (Schema::hasTable('application_settings')) {
            $settings = DB::table('application_settings')->select(['server_key', 'client_key', 'midtrans_is_production'])->first();

            if ($settings && (filled($settings->server_key) || filled($settings->client_key) || (bool) $settings->midtrans_is_production)) {
                throw new RuntimeException('PreviewSeeder dibatalkan: pengaturan Midtrans pada database preview tidak kosong atau masih production.');
            }
        }
    }

    private function normalizePath(string $path): string
    {
        $resolved = realpath($path) ?: $path;

        return strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resolved));
    }

    private function seedFeeItems(Foundation $foundation): void
    {
        foreach ([
            ['label' => 'a. Iuran Siswa Jenjang Madrasah Ibtidaiyah', 'amount' => 1000, 'sort_order' => 1],
            ['label' => 'b. Iuran Siswa Jenjang Madrasah Tsanawiyah/SMP', 'amount' => 1000, 'sort_order' => 2],
            ['label' => 'c. Iuran Kepala/Guru ASN Madrasah Bersertifikasi', 'amount' => 20000, 'sort_order' => 3],
            ['label' => 'd. Iuran Kepala/Guru ASN Madrasah Belum Sertifikasi', 'amount' => 15000, 'sort_order' => 4],
            ['label' => 'e. Iuran Kepala/Guru Madrasah Yayasan Bersertifikasi/Inpassing', 'amount' => 12000, 'sort_order' => 5],
            ['label' => 'f. Iuran Kepala/Guru Madrasah Yayasan Belum Bersertifikasi', 'amount' => 4000, 'sort_order' => 6],
        ] as $item) {
            PaymentFeeItem::query()->updateOrCreate(
                ['foundation_id' => $foundation->id, 'section' => PaymentFeeItem::SECTION_DUES, 'label' => $item['label']],
                ['amount' => $item['amount'], 'sort_order' => $item['sort_order']],
            );
        }
    }

    private function seedInstitutionalSnapshots(School $school, User $admin): void
    {
        foreach ([
            '2024/2025' => [
                'students' => ['k1' => 10, 'k2' => 8, 'k3' => 7, 'k4' => 6, 'k5' => 5, 'k6' => 4],
                'educators' => ['asn_certified' => 2, 'asn_uncertified' => 1, 'foundation_certified_inpassing' => 3, 'foundation_uncertified' => 2],
            ],
            '2025/2026' => [
                'students' => ['k1' => 12, 'k2' => 10, 'k3' => 8, 'k4' => 6, 'k5' => 4, 'k6' => 2],
                'educators' => ['asn_certified' => 3, 'asn_uncertified' => 1, 'foundation_certified_inpassing' => 2, 'foundation_uncertified' => 2],
            ],
        ] as $academicYear => $snapshot) {
            StudentEnrollment::query()->updateOrCreate(
                ['school_id' => $school->id, 'academic_year' => $academicYear],
                [...$snapshot['students'], 'submitted_by' => $admin->id],
            );
            EducatorRecap::query()->updateOrCreate(
                ['school_id' => $school->id, 'academic_year' => $academicYear],
                [...$snapshot['educators'], 'submitted_by' => $admin->id],
            );
        }
    }

    /** @param array<string, mixed> $attributes */
    private function invoice(Foundation $foundation, School $school, Employee $teacher, User $user, array $attributes): PaymentInvoice
    {
        return PaymentInvoice::query()->updateOrCreate(
            ['invoice_number' => $attributes['invoice_number']],
            array_merge([
                'foundation_id' => $foundation->id,
                'school_id' => $school->id,
                'employee_id' => $teacher->id,
                'user_id' => $user->id,
                'notes' => 'Fixture preview SIDIKMA 6B; bukan data produksi.',
            ], $attributes),
        );
    }

    private function paidTransaction(PaymentInvoice $invoice, Foundation $foundation, School $school, User $user, int $amount, string $reference): void
    {
        PaymentTransaction::query()->updateOrCreate(
            ['gateway_order_id' => $reference],
            [
                'payment_invoice_id' => $invoice->id,
                'user_id' => $user->id,
                'school_id' => $school->id,
                'legacy_payment_id' => $invoice->id + 10000,
                'amount' => $amount,
                'payment_method' => PaymentInvoice::METHOD_TRANSFER,
                'status' => PaymentTransaction::STATUS_PAID,
                'transacted_at' => $invoice->paid_at ?? now(),
                'legacy_snapshot' => ['source' => 'preview_fixture', 'foundation_id' => $foundation->id],
            ],
        );
    }
}
