<?php

namespace App\Filament\Resources\SchoolInvoices\Tables;

use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Filament\Resources\Billings\Tables\BillingsTable;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchoolInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Nomor Invoice')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Jenis Pembayaran')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('academic_year')
                    ->label('Tahun')
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Periode')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal Tagihan')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Pembayaran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === PaymentInvoice::STATUS_PAID ? 'Lunas' : 'Belum Lunas')
                    ->color(fn (string $state): string => $state === PaymentInvoice::STATUS_PAID ? 'success' : 'danger'),
                TextColumn::make('paid_at')
                    ->label('Tanggal Pembayaran')
                    ->dateTime('d-m-Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->recordActions([
                BillingsTable::payAction(),
                ViewAction::make()
                    ->label('Lihat')
                    ->icon('heroicon-o-eye'),
                Action::make('downloadProof')
                    ->label('Download Bukti Pembayaran')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (PaymentInvoice $record): string => route('school-invoices.proof', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (PaymentInvoice $record): bool => $record->status === PaymentInvoice::STATUS_UNPAID
                        || ($record->status === PaymentInvoice::STATUS_PAID
                            && ($record->paid_at !== null || $record->transactions()->where('status', PaymentTransaction::STATUS_PAID)->exists()))),
            ])
            ->recordActionsColumnLabel('Aksi')
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada invoice')
            ->emptyStateDescription('Invoice sekolah akan tampil pada halaman ini.')
            ->emptyStateIcon('heroicon-o-document-currency-dollar');
    }
}
