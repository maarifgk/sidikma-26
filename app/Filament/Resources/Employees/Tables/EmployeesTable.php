<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmployeesTable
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
                    ->size(48)
                    ->defaultImageUrl(asset('images/default-avatar.svg')),
                TextColumn::make('name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('employee_code')
                    ->label('EWANUGK')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('school.name')
                    ->label('Asal Madrasah')
                    ->placeholder('-')
                    ->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('employment_status')
                    ->label('Status Kepegawaian')
                    ->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => Employee::employmentStatusLabel($state))
                    ->wrap()
                    ->sortable(),
                TextColumn::make('currentAssignment.position.name')
                    ->label('Ketugasan')
                    ->placeholder('-')
                    ->description(function (Employee $record): ?string {
                        $assignment = $record->currentAssignment;

                        if (! $assignment) {
                            return null;
                        }

                        $details = [];

                        if (filled($assignment->decree_number)) {
                            $details[] = "SK {$assignment->decree_number}";
                        }

                        if (filled($assignment->decree_period)) {
                            $details[] = "Periode {$assignment->decree_period}";
                        }

                        if ($assignment->start_date) {
                            $period = $assignment->start_date->locale('id')->translatedFormat('d F Y');

                            if ($assignment->end_date) {
                                $period .= ' - '.$assignment->end_date->locale('id')->translatedFormat('d F Y');
                            }

                            $details[] = $period;
                        }

                        return filled($details) ? implode(' • ', $details) : null;
                    })
                    ->description(null)
                    ->wrap(),
                TextColumn::make('employee_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Employee::TYPE_GURU => 'Guru',
                        Employee::TYPE_PEGAWAI => 'Pegawai',
                        default => $state,
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assignments_count')
                    ->label('Riwayat Penugasan')
                    ->counts('assignments')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nuptk')
                    ->label('NUPTK')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : '0')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.email')
                    ->label('Akun User')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->label('Nomor Telepon')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('school_id')
                    ->label('Sekolah/Madrasah')
                    ->relationship('school', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('employee_type')
                    ->label('Jenis')
                    ->options([
                        Employee::TYPE_GURU => 'Guru',
                        Employee::TYPE_PEGAWAI => 'Pegawai',
                    ]),
                SelectFilter::make('employment_status')
                    ->label('Status Kepegawaian')
                    ->options(Employee::employmentStatusOptions()),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak aktif'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->tooltip('Edit'),
                ViewAction::make()
                    ->label('View')
                    ->iconButton()
                    ->tooltip('Lihat detail'),
                Action::make('resetAccountPassword')
                    // REC-11 / RCA-009 / REC11-DEF-007:
                    // The employee table exposed no action for the password
                    // reset contract exercised by the regression test.
                    ->label('Reset password akun')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->schema([
                        TextInput::make('password')
                            ->label('Password Baru')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->minLength(8)
                            ->required()
                            ->confirmed(),
                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Password Baru')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->minLength(8)
                            ->required(),
                    ])
                    ->authorize(fn (Employee $record): bool => Gate::allows('update', $record))
                    ->visible(fn (Employee $record): bool => $record->user_id !== null)
                    ->requiresConfirmation()
                    ->action(function (Employee $record, array $data): void {
                        Gate::authorize('update', $record);

                        $account = $record->user;

                        if ($account === null) {
                            throw ValidationException::withMessages([
                                'password' => 'Guru/pegawai ini belum memiliki akun SIDIKMA.',
                            ]);
                        }

                        $account->forceFill([
                            'password' => Hash::make($data['password']),
                        ])->save();
                    }),
                DeleteAction::make()
                    ->label('Delete')
                    ->iconButton()
                    ->tooltip('Hapus'),
                RestoreAction::make()
                    ->iconButton()
                    ->tooltip('Pulihkan'),
                Action::make('forceDeleteBlocked')
                    ->label('Hapus permanen')
                    ->iconButton()
                    ->tooltip('Hapus permanen diblokir untuk melindungi presensi, pembayaran, SK, dokumen, dan histori pegawai.')
                    ->color('danger')
                    ->disabled()
                    ->visible(fn (Employee $record): bool => $record->trashed()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->defaultSort('name')
            ->emptyStateHeading('Belum ada data guru/pegawai')
            ->emptyStateDescription('Data guru atau pegawai yang ditambahkan akan tampil di halaman ini.')
            ->emptyStateIcon('heroicon-o-identification');
    }
}
