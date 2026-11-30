<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')
                    ->label('No')
                    ->rowIndex(),
                ImageColumn::make('avatar_path')
                    ->label('Image')
                    ->disk('public')
                    ->circular()
                    ->size(44)
                    ->defaultImageUrl(asset('images/default-avatar.svg')),
                TextColumn::make('name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone_number')
                    ->label('Nomor Telepon')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        User::ROLE_ADMIN_INDUK => 'Admin Induk',
                        User::ROLE_ADMIN_SEKOLAH_MADRASAH => 'Admin Sekolah/Madrasah',
                        User::ROLE_GURU_PEGAWAI => 'Guru/Pegawai',
                        default => $state,
                    }),
                ToggleColumn::make('is_active')
                    ->label('Status')
                    ->disabled(fn (User $record): bool => $record->is(auth()->user())
                        || ! auth()->user()?->can('update', $record))
                    ->updateStateUsing(function (User $record, bool $state): bool {
                        $previousState = (bool) $record->is_active;

                        try {
                            $connection = $record->getConnectionName()
                                ?: (string) config('database.default');
                            $columns = self::writableUserColumns($connection);
                            $attributes = [];

                            if (in_array('is_active', $columns, true)) {
                                $attributes['is_active'] = $state;
                            } elseif (in_array('status', $columns, true)) {
                                // Legacy SIDIKMA schemas expose status as the
                                // writable source for generated is_active.
                                $attributes['status'] = $state ? 'ON' : 'OFF';
                            } else {
                                throw new \RuntimeException(
                                    'Tidak ditemukan kolom status pengguna yang writable.',
                                );
                            }

                            if (in_array('updated_by', $columns, true)) {
                                $attributes['updated_by'] = auth()->id();
                            }

                            $record->forceFill($attributes)->save();
                            $record->refresh();

                            return (bool) $record->is_active;
                        } catch (Throwable $exception) {
                            Log::error('Unable to update user active status.', [
                                'user_id' => $record->getKey(),
                                'requested_state' => $state,
                                'exception_class' => $exception::class,
                            ]);

                            Notification::make()
                                ->danger()
                                ->title('Status akun gagal diperbarui')
                                ->body('Struktur status pengguna belum dapat ditulis. Periksa log aplikasi.')
                                ->send();

                            return $previousState;
                        }

                    })
                    ->sortable(),
                TextColumn::make('memberships_count')
                    ->label('Jumlah Penugasan')
                    ->counts('memberships')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('createdBy.name')
                    ->label('Dibuat oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedBy.name')
                    ->label('Diperbarui oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->preload()
                    ->searchable(),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak aktif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
                DeleteAction::make()
                    ->label('Delete')
                    ->after(function (User $record): void {
                        if (filled($record->avatar_path)) {
                            Storage::disk('public')->delete($record->avatar_path);
                        }
                    }),
            ])
            ->toolbarActions([])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada data user')
            ->emptyStateIcon('heroicon-o-users');
    }

    /** @return array<int, string> */
    private static function writableUserColumns(string $connection): array
    {
        return collect(DatabaseSchema::connection($connection)->getColumns('users'))
            ->filter(fn (array $column): bool => blank($column['generation'] ?? null)
                && ! ($column['computed'] ?? false))
            ->pluck('name')
            ->values()
            ->all();
    }
}
