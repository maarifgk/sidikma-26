<?php

namespace App\Filament\Resources\SchoolInvoices;

use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\Pages\ViewSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\Tables\SchoolInvoicesTable;
use App\Models\PaymentInvoice;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SchoolInvoiceResource extends Resource
{
    protected static ?string $model = PaymentInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    // REC-18F / RCA-018F-INVOICE-NAV-REGISTRATION / DEF-INVOICE-NAV-018F-001
    // Let Filament register the resource navigation and apply canViewAny().
    protected static bool $shouldRegisterNavigation = true;

    protected static string|UnitEnum|null $navigationGroup = 'PAYMENT';

    protected static ?string $navigationLabel = 'Invoice';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Invoice';

    protected static ?string $pluralModelLabel = 'Invoice';

    protected static ?string $slug = 'school-invoices';

    protected static ?string $recordTitleAttribute = 'invoice_number';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH) ?? false;
    }

    public static function table(Table $table): Table
    {
        return SchoolInvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchoolInvoices::route('/'),
            'view' => ViewSchoolInvoice::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->hasRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH)) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->with(['school', 'employee'])
            ->whereIn('school_id', $user->accessibleSchoolIds())
            ->latest('created_at');
    }
}
