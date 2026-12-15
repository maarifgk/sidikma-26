<?php

namespace App\Filament\Resources\Billings\Tables;

use App\Filament\Resources\Billings\Pages\ListBillings;
use App\Models\MidtransTransaction;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\Payments\MidtransPaymentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BillingsTable
{
    public static function configure(Table $table, bool $withActions = true): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('school.name')
                    ->label('Asal Madrasah')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Jenis Pembayaran')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('amount')
                    ->label('Nilai')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas')
                    ->color(fn (string $state): string => $state === PaymentInvoice::STATUS_PAID ? 'success' : 'warning'),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),
            ])
            ->recordActions($withActions ? [
                Action::make('pay')
                    ->label('Bayar QRIS')
                    ->icon('heroicon-o-credit-card')
                    ->color('primary')
                    ->button()
                    ->visible(fn (PaymentInvoice $record): bool => Filament::getCurrentPanel()?->getId() === 'app'
                        && $record->status === PaymentInvoice::STATUS_UNPAID
                        && (auth()->user()?->can('view', $record) ?? false))
                    ->disabled(fn (PaymentInvoice $record): bool => (float) $record->amount <= 0 || (int) $record->getKey() === 837)
                    ->modalHeading('Bayar Tagihan')
                    ->modalContent(fn (PaymentInvoice $record) => view('filament.app.resources.billings.pay', ['invoice' => $record]))
                    ->requiresConfirmation()
                    ->modalSubmitActionLabel('Buka QRIS Midtrans')
                    ->action(function (PaymentInvoice $record, ListBillings $livewire): void {
                        $checkout = app(MidtransPaymentService::class)->checkout($record);
                        $livewire->dispatch('midtrans-checkout', ...$checkout);
                    }),
                EditAction::make()
                    ->label('Edit')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->isAdminInduk() ?? false),
                DeleteAction::make()
                    ->label('Delete')
                    ->color('danger')
                    ->visible(fn (): bool => auth()->user()?->isAdminInduk() ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Hapus pembayaran dan histori transaksi?')
                    ->modalDescription('Histori pembayaran dan transaksi Midtrans terkait akan ikut dihapus dan tidak dapat dipulihkan.')
                    ->action(function (PaymentInvoice $record): void {
                        DB::transaction(function () use ($record): void {
                            PaymentTransaction::query()
                                ->where('payment_invoice_id', $record->getKey())
                                ->delete();
                            MidtransTransaction::query()
                                ->where('payment_invoice_id', $record->getKey())
                                ->delete();
                            $record->delete();
                        });
                    }),
            ] : [])
            ->contentFooter(fn () => Filament::getCurrentPanel()?->getId() === 'app' ? view('filament.app.resources.billings.checkout-footer') : null)
            ->recordActionsColumnLabel(fn (): ?string => Filament::getCurrentPanel()?->getId() === 'app'
                ? 'Action'
                : ((auth()->user() instanceof User && auth()->user()->isAdminInduk()) ? 'Actions' : null))
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada pembayaran')
            ->emptyStateDescription('Pembayaran yang terhubung dengan akun akan tampil di halaman ini.')
            ->emptyStateIcon('heroicon-o-document-minus');
    }
}
