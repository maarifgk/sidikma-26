<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Pages\CreateRecord;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Schemas\EmployeeCreateForm;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\Membership;
use App\Models\PaymentInvoice;
use App\Models\School;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected static ?string $title = 'Tambah Guru/Pegawai';

    protected static bool $canCreateAnother = false;

    private ?string $applicationPassword = null;

    private ?string $assignmentStartDate = null;

    private ?int $positionId = null;

    private ?string $decreePeriod = null;

    public function form(Schema $schema): Schema
    {
        return EmployeeCreateForm::configure($schema);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $school = School::query()
            ->accessibleTo($actor)
            ->find($data['school_id'] ?? null);

        if (! $school instanceof School) {
            throw ValidationException::withMessages([
                'school_id' => 'Sekolah/madrasah tidak tersedia atau berada di luar kewenangan Anda.',
            ]);
        }

        if (($data['decree_period'] ?? null) === 'Juli') {
            $year = (int) \Carbon\Carbon::parse((string) ($data['assignment_start_date'] ?? now()))->year;
            $firstSemesterInvoices = PaymentInvoice::query()
                ->where('school_id', $school->getKey())
                ->whereNotNull('due_date')
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', '<=', 6)
                ->whereRaw('LOWER(description) LIKE ?', ['%iuran%']);

            if (! $firstSemesterInvoices->exists()
                || (clone $firstSemesterInvoices)->where('status', '!=', PaymentInvoice::STATUS_PAID)->exists()) {
                throw ValidationException::withMessages([
                    'decree_period' => "Perpanjangan SK periode Juli membutuhkan pelunasan seluruh IURAN Januari-Juni {$year} terlebih dahulu.",
                ]);
            }
        }

        $this->applicationPassword = $data['application_password'] ?? null;
        $this->assignmentStartDate = $data['assignment_start_date'] ?? null;
        $this->positionId = filled($data['position_id'] ?? null)
            ? (int) $data['position_id']
            : null;
        $this->decreePeriod = $data['decree_period'] ?? null;
        unset(
            $data['application_password'],
            $data['assignment_start_date'],
            $data['position_id'],
            $data['decree_period'],
            $data['decree_period_gap'],
        );

        $data['foundation_id'] = $school->foundation_id;
        $data['employee_type'] = str_starts_with((string) $data['employment_status'], 'Pegawai')
            ? Employee::TYPE_PEGAWAI
            : Employee::TYPE_GURU;
        $data['is_active'] = true;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        $connection = (string) config('database.default');
        $this->assertSharedDatabaseConnection($connection);
        $userColumns = $this->writableUserColumns($connection);

        if (! array_key_exists('name', $userColumns)
            && ! array_key_exists('nama_lengkap', $userColumns)) {
            throw ValidationException::withMessages([
                'form' => 'Data akun pengguna tidak dapat disimpan karena kolom nama tidak tersedia.',
            ]);
        }

        $database = DB::connection($connection);
        $avatarPath = $data['avatar_path'] ?? null;
        $transactionStarted = false;
        $commitAttempted = false;
        $rollbackSucceeded = false;

        try {
            $database->beginTransaction();
            $transactionStarted = true;

            $account = new User;
            $account->setConnection($connection);
            $account->fill($this->userAttributes($data, $actor, $userColumns));
            $account->save();
            $account->syncRoles([User::ROLE_GURU_PEGAWAI]);

            $employee = new Employee;
            $employee->setConnection($connection);
            $employee->fill([
                ...$data,
                'user_id' => $account->getKey(),
            ]);
            $employee->save();

            $membership = new Membership;
            $membership->setConnection($connection);
            $membership->fill([
                'user_id' => $account->getKey(),
                'foundation_id' => $employee->foundation_id,
                'school_id' => $employee->school_id,
                'status' => 'active',
                'start_date' => $this->assignmentStartDate,
            ]);
            $membership->save();

            $assignment = new EmployeeAssignment;
            $assignment->setConnection($connection);
            $assignment->fill([
                'employee_id' => $employee->getKey(),
                'employee_position_id' => $this->positionId,
                'foundation_id' => $employee->foundation_id,
                'school_id' => $employee->school_id,
                'start_date' => $this->assignmentStartDate,
                'decree_period' => $this->decreePeriod,
                'status' => EmployeeAssignment::STATUS_ACTIVE,
                'is_primary' => true,
            ]);
            $assignment->save();

            $commitAttempted = true;
            $database->commit();

            return $employee;
        } catch (Throwable $exception) {
            Log::error('Employee creation failed.', [
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
                'exception_file' => $exception->getFile(),
                'exception_line' => $exception->getLine(),
                'phase' => $commitAttempted ? 'commit' : 'transaction',
            ]);

            if ($transactionStarted && ! $commitAttempted) {
                try {
                    if ($database->transactionLevel() > 0) {
                        $database->rollBack();
                    }

                    $rollbackSucceeded = true;
                } catch (Throwable $rollbackException) {
                    Log::error('Employee creation rollback failed.', [
                        'exception_class' => $rollbackException::class,
                        'original_exception_class' => $exception::class,
                    ]);
                }
            }

            if ($rollbackSucceeded && is_string($avatarPath) && filled($avatarPath)) {
                $this->deleteUnreferencedAvatar($connection, $avatarPath);
            }

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'form' => 'Data guru/pegawai gagal disimpan. Silakan periksa kembali data dan coba lagi.',
            ]);
        }
    }

    /** @return array<string, array<string, mixed>> */
    private function writableUserColumns(string $connection): array
    {
        try {
            return collect(DatabaseSchema::connection($connection)->getColumns('users'))
                ->filter(fn (array $column): bool => blank($column['generation'] ?? null)
                    && ! ($column['computed'] ?? false))
                ->keyBy('name')
                ->all();
        } catch (Throwable $exception) {
            Log::error('Unable to inspect users schema for employee creation.', [
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
                'exception_file' => $exception->getFile(),
                'exception_line' => $exception->getLine(),
            ]);

            throw ValidationException::withMessages([
                'form' => 'Data guru/pegawai belum dapat disimpan karena struktur akun pengguna tidak dapat diperiksa.',
            ]);
        }
    }

    /** @param array<string, mixed> $data
     *  @param array<string, array<string, mixed>> $userColumns
     */
    private function userAttributes(array $data, User $actor, array $userColumns): array
    {
        $attributes = array_replace([
            'nuptk' => '0',
            'ptt_lulus' => '-',
            'p_studi' => '-',
            'nama_kelas' => '-',
            'nama_jurusan' => '-',
            'tempat_lahir' => '-',
            'skbfr2025' => '-',
            'no_tlp' => null,
            'phone_number' => null,
            'role' => 0,
            'thn_pelajaran' => (string) now()->year,
            'kelas1' => 0,
            'kelas2' => 0,
            'kelas3' => 0,
            'kelas4' => 0,
            'kelas5' => 0,
            'kelas6' => 0,
            'kelas7' => 0,
            'kelas8' => 0,
            'kelas9' => 0,
            'jumlahsiswa' => 0,
            'akreditasi' => '-',
            'masaakreditasi' => '-',
            'statustanah' => '-',
            'luastanah' => '0',
            'sertifikat' => '-',
            'atasnama' => '-',
            'phbnu' => '-',
            'is_active' => true,
        ], [
            'name' => $data['name'],
            'nama_lengkap' => $data['name'],
            // users.nuptk is NOT NULL in production; employees.nuptk remains NULL.
            'nuptk' => $data['nuptk'] ?? '0',
            'ptt_lulus' => $data['last_education'] ?? '-',
            'p_studi' => $data['program_study'] ?? '-',
            'email' => $data['email'],
            'nama_kelas' => '-',
            'nama_jurusan' => '-',
            'tempat_lahir' => $data['birth_place'] ?? '-',
            'skbfr2025' => '-',
            'no_tlp' => $data['phone'] ?? null,
            'phone_number' => $data['phone'] ?? null,
            'password' => $this->applicationPassword,
            'role' => 0,
            'thn_pelajaran' => (string) now()->year,
            'kelas1' => 0,
            'kelas2' => 0,
            'kelas3' => 0,
            'kelas4' => 0,
            'kelas5' => 0,
            'kelas6' => 0,
            'kelas7' => 0,
            'kelas8' => 0,
            'kelas9' => 0,
            'jumlahsiswa' => 0,
            'akreditasi' => '-',
            'masaakreditasi' => '-',
            'statustanah' => '-',
            'luastanah' => '0',
            'sertifikat' => '-',
            'atasnama' => '-',
            'phbnu' => '-',
            'created_by' => $actor->getKey(),
            'updated_by' => $actor->getKey(),
        ]);

        // Legacy production schemas may use nama_lengkap as the writable
        // source for a generated users.name column.
        if (array_key_exists('nama_lengkap', $userColumns)) {
            $attributes['nama_lengkap'] = $data['name'];
        }

        if (! array_key_exists('name', $userColumns)) {
            unset($attributes['name']);
        }

        // Some legacy schemas derive is_active from a writable status field.
        if (! array_key_exists('is_active', $userColumns) && array_key_exists('status', $userColumns)) {
            $attributes['status'] = 'ON';
        }

        $payload = array_intersect_key($attributes, $userColumns);
        $missingRequiredColumns = collect($userColumns)
            ->reject(fn (array $column, string $name): bool => in_array($name, [
                'id', 'created_at', 'updated_at',
            ], true))
            ->filter(fn (array $column, string $name): bool => ! ($column['auto_increment'] ?? false)
                && ! ($column['nullable'] ?? false)
                && ($column['default'] ?? null) === null
                && (! array_key_exists($name, $payload) || $payload[$name] === null))
            ->keys()
            ->values()
            ->all();

        if ($missingRequiredColumns !== []) {
            throw ValidationException::withMessages([
                'form' => 'Data guru/pegawai belum dapat disimpan karena kolom wajib users belum memiliki nilai: '
                    . implode(', ', $missingRequiredColumns) . '.',
            ]);
        }

        return $payload;
    }

    private function deleteUnreferencedAvatar(string $connection, string $avatarPath): void
    {
        try {
            if (Employee::on($connection)->where('avatar_path', $avatarPath)->exists()) {
                Log::warning('Skipped employee avatar cleanup because the path is still referenced.');

                return;
            }

            Storage::disk('public')->delete($avatarPath);
        } catch (Throwable $cleanupException) {
            Log::warning('Failed to clean up employee avatar after rollback.', [
                'exception_class' => $cleanupException::class,
            ]);
        }
    }

    private function assertSharedDatabaseConnection(string $connection): void
    {
        $default = config("database.connections.{$connection}", []);
        $sidikma = config('database.connections.sidikma_induk', []);
        $activityConnection = config('activitylog.database_connection');

        if (filled($activityConnection) && $activityConnection !== $connection) {
            throw ValidationException::withMessages([
                'form' => 'Data guru/pegawai belum dapat disimpan karena koneksi pencatatan aktivitas belum sama.',
            ]);
        }

        $keys = in_array($default['driver'] ?? null, ['mysql', 'mariadb', 'pgsql', 'sqlsrv'], true)
            ? ['driver', 'host', 'port', 'database', 'username', 'unix_socket']
            : ['driver', 'database'];

        foreach ($keys as $key) {
            if ((string) ($default[$key] ?? '') !== (string) ($sidikma[$key] ?? '')) {
                throw ValidationException::withMessages([
                    'form' => 'Data guru/pegawai belum dapat disimpan karena koneksi database modul belum sama.',
                ]);
            }
        }
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Simpan');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Kembali');
    }
}
