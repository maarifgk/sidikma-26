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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedRoleName = $data['role_name'] ?? null;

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

        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : true;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $this->writableUserAttributes($data);
    }

    protected function afterCreate(): void
    {
        if (filled($this->selectedRoleName)) {
            $this->getRecord()->syncRoles([$this->selectedRoleName]);
        }

        app(SchoolAdminMembershipService::class)->sync($this->getRecord());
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
                ->pluck('name')
                ->flip();
        } catch (Throwable $exception) {
            Log::error('Unable to inspect users schema for admin creation.', [
                'exception_class' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'form' => 'Akun admin belum dapat disimpan karena struktur tabel pengguna tidak dapat diperiksa.',
            ]);
        }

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

        // Remove form-only fields and any runtime field absent from the
        // actual users table before Eloquent builds the INSERT statement.
        return array_intersect_key($data, $columns->all());
    }
}
