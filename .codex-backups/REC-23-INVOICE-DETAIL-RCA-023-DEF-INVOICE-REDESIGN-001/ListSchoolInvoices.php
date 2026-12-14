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

    public ?string $selectedIuranPeriod = null;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.app.resources.school-invoices.summary')
                ->viewData(fn (): array => $this->summaryViewData()),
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

    /** @return array<string, mixed> */
    private function summaryViewData(): array
    {
        $iuranPeriods = $this->iuranPeriods();
        $selectedPeriod = $this->selectedIuranPeriod;

        if (! filled($selectedPeriod) || ! array_key_exists($selectedPeriod, $iuranPeriods)) {
            $selectedPeriod = array_key_first($iuranPeriods);
            $this->selectedIuranPeriod = $selectedPeriod;
        }

        return [
            ...$this->summaryData(),
            'feeSections' => $this->feeSections(),
            'iuranPeriods' => $iuranPeriods,
            'selectedIuranPeriod' => $selectedPeriod,
            'selectedIuranSummary' => $selectedPeriod !== null ? $iuranPeriods[$selectedPeriod] : null,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function iuranPeriods(): array
    {
        $periods = [];

        foreach (SchoolInvoiceResource::getEloquentQuery()->get() as $invoice) {
            if (! str_contains(strtolower((string) $invoice->description), 'iuran')) {
                continue;
            }

            [$key, $label, $sort] = $this->iuranPeriod($invoice);
            $periods[$key] ??= [
                'label' => $label,
                'sort' => $sort,
                'schoolName' => $invoice->school?->name ?? '-',
                'invoices' => [],
                'invoiceCount' => 0,
                'totalAmount' => 0.0,
                'paidAmount' => 0.0,
                'unpaidAmount' => 0.0,
                'paidCount' => 0,
                'unpaidCount' => 0,
            ];

            $amount = (float) $invoice->amount;
            $isPaid = $invoice->status === PaymentInvoice::STATUS_PAID;
            $periods[$key]['invoices'][] = [
                'invoiceNumber' => $invoice->invoice_number,
                'description' => $invoice->description ?: 'IURAN',
                'amount' => $amount,
                'paidAmount' => $isPaid ? $amount : 0.0,
                'remainingAmount' => $isPaid ? 0.0 : $amount,
                'status' => $invoice->status,
            ];
            $periods[$key]['invoiceCount']++;
            $periods[$key]['totalAmount'] += $amount;
            $periods[$key][$isPaid ? 'paidAmount' : 'unpaidAmount'] += $amount;
            $periods[$key][$isPaid ? 'paidCount' : 'unpaidCount']++;
        }

        return collect($periods)
            ->sortByDesc('sort')
            ->map(function (array $period): array {
                $period['status'] = $period['unpaidAmount'] <= 0
                    ? 'Lunas'
                    : ($period['paidAmount'] > 0 ? 'Sebagian Lunas' : 'Belum Lunas');

                return $period;
            })
            ->all();
    }

    /** @return array{0: string, 1: string, 2: int} */
    private function iuranPeriod(PaymentInvoice $invoice): array
    {
        if ($invoice->due_date !== null) {
            $year = (int) $invoice->due_date->format('Y');

            if ((int) $invoice->due_date->format('n') <= 6) {
                return [
                    $year.'-01',
                    "Pembayaran IURAN Januari – Juni {$year}",
                    $year * 10 + 1,
                ];
            }

            return [
                $year.'-07',
                "Pembayaran IURAN Juli – Desember {$year}",
                $year * 10 + 2,
            ];
        }

        $academicYear = (string) $invoice->academic_year;

        return [
            'academic-'.$academicYear,
            "Pembayaran IURAN {$academicYear}",
            0,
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
