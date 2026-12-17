<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\CreateRecord;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\SchoolAdminMembershipService;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Tambah Admin';

    protected static bool $canCreateAnother = false;

    private ?string $selectedRoleName = null;

    private ?int $selectedSchoolId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedRoleName = $data['role_name'] ?? null;
        $this->selectedSchoolId = filled($data['school_id'] ?? null)
            ? (int) $data['school_id']
            : null;

        if (! in_array($this->selectedRoleName, [
            User::ROLE_ADMIN_INDUK,
            User::ROLE_ADMIN_SEKOLAH_MADRASAH,
            User::ROLE_GURU_PEGAWAI,
        ], true)) {
            throw ValidationException::withMessages([
                'role_name' => 'Role akun tidak valid.',
            ]);
        }

        unset($data['role_name']);
        unset($data['school_id']);

        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : true;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();
        $data['nuptk'] = $this->normalizeNuptk($data['nuptk'] ?? null);

        return $this->writableUserAttributes($data);
    }

    protected function afterCreate(): void
    {
        if (filled($this->selectedRoleName)) {
            $this->getRecord()->syncRoles([$this->selectedRoleName]);
        }

        app(SchoolAdminMembershipService::class)->sync(
            $this->getRecord(),
            $this->selectedSchoolId,
        );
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

    /** @param array<string, mixed> $data */
    private function writableUserAttributes(array $data): array
    {
        $connection = (string) config('database.default');

        try {
            $columns = collect(DatabaseSchema::connection($connection)->getColumns('users'))
                ->filter(fn (array $column): bool => blank($column['generation'] ?? null)
                    && ! ($column['computed'] ?? false))
                ->keyBy('name');
        } catch (Throwable $exception) {
            Log::error('Unable to inspect users schema for admin creation.', [
                'exception_class' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'form' => 'Akun admin belum dapat disimpan karena struktur tabel pengguna tidak dapat diperiksa.',
            ]);
        }

        // Keep the legacy users columns populated when they exist. These are
        // the same values used by the Guru/Pegawai account creation flow.
        $data = array_replace([
            'nuptk' => '0',
            'ptt_lulus' => '-',
            'p_studi' => '-',
            'nama_kelas' => '-',
            'nama_jurusan' => '-',
            'tempat_lahir' => '-',
            'skbfr2025' => '-',
            'no_tlp' => null,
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
        ], $data);

        if (! $columns->has('name') && ! $columns->has('nama_lengkap')) {
            throw ValidationException::withMessages([
                'name' => 'Kolom nama akun tidak tersedia pada struktur pengguna.',
            ]);
        }

        // On the legacy production schema, users.name is generated from
        // users.nama_lengkap and must never be included in INSERT data.
        if ($columns->has('nama_lengkap')) {
            $data['nama_lengkap'] = $data['name'] ?? null;
        }

        if (! $columns->has('name')) {
            unset($data['name']);
        }

        // Some legacy schemas derive is_active from a writable status field.
        if (! $columns->has('is_active') && $columns->has('status')) {
            $data['status'] = ($data['is_active'] ?? true) ? 'ON' : 'OFF';
        }

        $payload = array_intersect_key($data, $columns->all());
        $missingRequiredColumns = $columns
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
                'form' => 'Akun admin belum dapat disimpan karena kolom wajib users belum memiliki nilai: '
                    . implode(', ', $missingRequiredColumns) . '.',
            ]);
        }

        // Remove form-only fields and any runtime field absent from the
        // actual users table before Eloquent builds the INSERT statement.
        return $payload;
    }

    private function normalizeNuptk(mixed $value): string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '' || $value === '0') {
            return '0';
        }

        if (preg_match('/^\d{16}$/', $value) !== 1) {
            throw ValidationException::withMessages([
                'form' => 'NUPTK harus berupa tepat 16 digit angka atau 0 jika belum tersedia.',
            ]);
        }

        return $value;
    }
}
