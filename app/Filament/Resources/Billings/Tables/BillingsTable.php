<?php

namespace App\Filament\Resources\Billings\Tables;

use App\Models\MidtransTransaction;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\Payments\ManualPaymentSettlementService;
use App\Services\Payments\MidtransPaymentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;

class BillingsTable
{
    public static function manualSettlementAction(): Action
    {
        return Action::make('manualSettlement')
            ->label('Konfirmasi Pelunasan')
            ->icon('heroicon-o-check-badge')
            ->color('warning')
            ->visible(fn (PaymentInvoice $record): bool => Filament::getCurrentPanel()?->getId() === 'admin'
                && $record->status === PaymentInvoice::STATUS_UNPAID
                && (auth()->user()?->isAdminInduk() ?? false))
            ->schema([
                TextInput::make('amount')->label('Nominal pembayaran')->numeric()->minValue(0.01)->required(),
                DatePicker::make('payment_date')->label('Tanggal pembayaran')->default(today())->maxDate(today())->required(),
                Select::make('payment_method')->label('Metode pembayaran terverifikasi')->options([
                    PaymentInvoice::METHOD_CASH => 'Tunai',
                    PaymentInvoice::METHOD_TRANSFER => 'Transfer Bank',
                    PaymentInvoice::METHOD_QRIS => 'QRIS',
                ])->required(),
                TextInput::make('reference')->label('Nomor referensi transaksi')->maxLength(100)->required(),
                FileUpload::make('receipt_path')->label('Bukti pembayaran')->disk('documents')->directory('manual-payment-confirmations')->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->required(),
                Textarea::make('note')->label('Keterangan/verifikasi')->maxLength(2000)->required(),
            ])
            ->modalHeading('Konfirmasi Pelunasan Manual')
            ->modalDescription('Gunakan hanya setelah bukti pembayaran diverifikasi. Ini tidak membuka metode pembayaran baru di checkout sekolah.')
            ->requiresConfirmation()
            ->modalSubmitActionLabel('Simpan Konfirmasi')
            ->action(function (PaymentInvoice $record, array $data): void {
                app(ManualPaymentSettlementService::class)->confirm($record, auth()->user(), $data);
                Notification::make()->title('Pelunasan manual dicatat')->success()->send();
            });
    }

    public static function payAction(): Action
    {
        return Action::make('pay')
            ->label('Bayar melalui Midtrans')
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
            ->modalSubmitActionLabel('Buka Midtrans')
            ->action(function (PaymentInvoice $record, $livewire): void {
                try {
                    $checkout = app(MidtransPaymentService::class)->checkout($record);
                    $livewire->dispatch('midtrans-checkout', ...$checkout);
                } catch (ValidationException $exception) {
                    $message = collect($exception->errors())->flatten()->first()
                        ?: 'Status pembayaran belum dapat dipastikan. Silakan coba kembali nanti.';
                    Notification::make()
                        ->title('Pembayaran Midtrans belum dapat dibuka')
                        ->body((string) $message)
                        ->warning()
                        ->send();
                } catch (AuthorizationException $exception) {
                    throw $exception;
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()
                        ->title('Pembayaran Midtrans belum dapat dibuka')
                        ->body('Terjadi kendala saat memeriksa sesi pembayaran. Silakan coba kembali nanti.')
                        ->danger()
                        ->send();
                }
            });
    }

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
                self::payAction(),
                self::manualSettlementAction(),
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
