<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Pages\ListRecords;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\Foundation;
use App\Models\PaymentInvoice;
use App\Models\PaymentFeeItem;
use App\Models\School;
use App\Models\User;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ListSchoolInvoices extends ListRecords
{
    protected static string $resource = SchoolInvoiceResource::class;

    protected static ?string $title = 'Invoice';

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.app.resources.school-invoices.summary')
                ->viewData(fn (): array => [
                    ...$this->summaryData(),
                    'feeSections' => $this->feeSections(),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    protected function getTableQuery(): Builder
    {
        return SchoolInvoiceResource::getEloquentQuery();
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /** @return array{schoolName: string, totalAmount: float, paidAmount: float, unpaidAmount: float} */
    private function summaryData(): array
    {
        $user = auth()->user();
        $query = SchoolInvoiceResource::getEloquentQuery();
        $schoolName = '-';

        if ($user instanceof User) {
            $schoolName = School::query()
                ->whereIn('id', $user->accessibleSchoolIds())
                ->orderBy('name')
                ->pluck('name')
                ->implode(', ');
        }

        return [
            'schoolName' => filled($schoolName) ? $schoolName : '-',
            'totalAmount' => (float) (clone $query)->sum('amount'),
            'paidAmount' => (float) (clone $query)
                ->where('status', PaymentInvoice::STATUS_PAID)
                ->sum('amount'),
            'unpaidAmount' => (float) (clone $query)
                ->where('status', PaymentInvoice::STATUS_UNPAID)
                ->sum('amount'),
        ];
    }

    /** @return array<int, array{heading: string, items: array<int, array{label: string, amount: float}>}> */
    private function feeSections(): array
    {
        $items = PaymentFeeItem::ensureDefaults(Foundation::application());

        return collect(PaymentFeeItem::sectionOptions())
            ->map(fn (string $heading, string $section): array => [
                'heading' => $heading,
                'items' => $items
                    ->where('section', $section)
                    ->map(fn (PaymentFeeItem $item): array => [
                        'label' => $item->label,
                        'amount' => (float) $item->amount,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
