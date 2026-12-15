<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VerifySidikmaPreview extends Command
{
    protected $signature = 'preview:verify {--fixtures : Verify the preview fixture rows as well}';

    protected $description = 'Verifikasi konfigurasi dan fixture SIDIKMA preview secara read-only';

    public function handle(): int
    {
        try {
            $this->verifyConfiguration();

            if ($this->option('fixtures')) {
                $this->verifyFixtures();
            }

            $this->info($this->option('fixtures') ? 'PREVIEW_CONFIG_OK PREVIEW_FIXTURES_OK' : 'PREVIEW_CONFIG_OK');

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function verifyConfiguration(): void
    {
        if (! app()->environment('preview') || (string) env('APP_ENV') !== 'preview') {
            throw new RuntimeException('APP_ENV efektif bukan preview.');
        }

        $expectedPath = $this->normalizePath((string) env('SIDIKMA_PREVIEW_DB_PATH'));
        if ($expectedPath === '' || ! is_file($expectedPath)) {
            throw new RuntimeException('SIDIKMA_PREVIEW_DB_PATH bukan file SQLite preview yang tersedia.');
        }

        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('Koneksi default bukan SQLite preview.');
        }

        foreach (['sqlite', 'sidikma_induk', 'mysql_sidikma'] as $connectionName) {
            $configuration = config('database.connections.'.$connectionName, []);
            $configuredPath = $this->normalizePath((string) ($configuration['database'] ?? ''));

            if (($configuration['driver'] ?? null) !== 'sqlite' || $configuredPath !== $expectedPath || filled($configuration['url'] ?? null)) {
                throw new RuntimeException('Koneksi '.$connectionName.' tidak terisolasi ke SQLite preview.');
            }

            $connection = DB::connection($connectionName);
            if ($connection->getDriverName() !== 'sqlite' || $this->normalizePath((string) $connection->getDatabaseName()) !== $expectedPath) {
                throw new RuntimeException('Koneksi efektif '.$connectionName.' tidak menuju SQLite preview.');
            }
        }

        if ((string) env('MIDTRANS_SERVER_KEY') !== ''
            || (string) env('MIDTRANS_CLIENT_KEY') !== ''
            || filter_var(env('MIDTRANS_IS_PRODUCTION'), FILTER_VALIDATE_BOOLEAN)
            || filter_var(env('SIDIKMA_PREVIEW_EXTERNAL_API_DISABLED'), FILTER_VALIDATE_BOOLEAN) !== true) {
            throw new RuntimeException('Midtrans atau API eksternal belum dinonaktifkan untuk preview.');
        }

        if (DB::connection()->getSchemaBuilder()->hasTable('application_settings')) {
            $settings = DB::table('application_settings')->select(['server_key', 'client_key', 'midtrans_is_production'])->first();

            if ($settings && (filled($settings->server_key) || filled($settings->client_key) || (bool) $settings->midtrans_is_production)) {
                throw new RuntimeException('Pengaturan Midtrans pada database preview tidak kosong atau masih production.');
            }
        }
    }

    private function verifyFixtures(): void
    {
        foreach (['schools', 'payment_invoices', 'payment_fee_items', 'student_enrollments', 'educator_recaps'] as $table) {
            if ((int) DB::table($table)->count() < 1) {
                throw new RuntimeException('Fixture preview tidak lengkap: '.$table.'.');
            }
        }

        if (! DB::table('payment_invoices')->where('invoice_number', 'INV-PREVIEW-HISTORICAL-NO-COMPONENT')->whereNull('due_date')->exists()) {
            throw new RuntimeException('Fixture invoice historis tanpa rincian tidak tersedia.');
        }

        foreach (['2024/2025', '2025/2026'] as $academicYear) {
            if (! DB::table('student_enrollments')->where('academic_year', $academicYear)->exists()
                || ! DB::table('educator_recaps')->where('academic_year', $academicYear)->exists()) {
                throw new RuntimeException('Fixture Data Kelembagaan belum lengkap untuk '.$academicYear.'.');
            }
        }
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        $resolved = realpath($path) ?: $path;

        return strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resolved));
    }
}
