<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Concerns\InteractsWithMidtransCheckout;
use App\Filament\Pages\ListRecords;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\Foundation;
use App\Models\PaymentInvoice;
use App\Models\PaymentFeeItem;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\User;
use App\Services\Payments\IuranInvoiceDetailService;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ListSchoolInvoices extends ListRecords
{
    use InteractsWithMidtransCheckout;

    protected static string $resource = SchoolInvoiceResource::class;

    protected static ?string $title = 'Detail Rincian Tagihan';

    public ?string $selectedIuranPeriod = null;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.app.resources.school-invoices.summary')
                ->viewData(fn (): array => $this->summaryViewData()),
            EmbeddedTable::make(),
            View::make('filament.app.resources.school-invoices.footer'),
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
        $iuranPeriods = $this->iuranPeriodsForDisplay();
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
    private function iuranPeriodsForDisplay(): array
    {
        $periods = [];
        $detailService = app(IuranInvoiceDetailService::class);

        foreach (SchoolInvoiceResource::getEloquentQuery()->with(['school', 'transactions'])->get() as $invoice) {
            if (! str_contains(strtolower((string) $invoice->description), 'iuran')) {
                continue;
            }

            $period = $detailService->periodFor($invoice);
            $academicYear = $period['academicYear'];
            $semesterKey = $period['semesterKey'];
            $periods[$academicYear] ??= [
                'label' => $academicYear,
                'schoolName' => $invoice->school?->name ?? '-',
                'sort' => $period['sort'],
                'totalAmount' => 0.0,
                'paidAmount' => 0.0,
                'unpaidAmount' => 0.0,
                'invoices' => [],
                'semesters' => [],
            ];
            $periods[$academicYear]['semesters'][$semesterKey] ??= $this->displaySemester($period['label']);

            $payment = $detailService->paymentSummary($invoice);
            $componentDetail = $detailService->componentsFor($invoice, $academicYear);
            $semester = &$periods[$academicYear]['semesters'][$semesterKey];
            $semester['invoices'][] = [
                'invoiceNumber' => $invoice->invoice_number,
                'description' => $invoice->description ?: 'IURAN',
                'amount' => (float) $invoice->amount,
                'paidAmount' => $payment['paidAmount'],
                'remainingAmount' => $payment['remainingAmount'],
                'status' => $invoice->status,
                'statusLabel' => $payment['statusLabel'],
                'viewUrl' => SchoolInvoiceResource::getUrl('view', ['record' => $invoice], panel: 'app', isAbsolute: false),
                'proofUrl' => $invoice->status === PaymentInvoice::STATUS_UNPAID
                    ? route('school-invoices.proof', $invoice)
                    : ($invoice->status === PaymentInvoice::STATUS_PAID && ($invoice->paid_at !== null || $invoice->transactions->contains(fn (PaymentTransaction $transaction): bool => $transaction->status === PaymentTransaction::STATUS_PAID))
                        ? route('school-invoices.proof', $invoice)
                        : null),
            ];
            $semester['totalAmount'] += (float) $invoice->amount;
            $semester['paidAmount'] += $payment['paidAmount'];
            $semester['unpaidAmount'] += $payment['remainingAmount'];
            if ($semester['components'] === []) {
                $semester['components'] = $componentDetail['components'];
                $semester['calculated_total'] = $componentDetail['totalCalculation'];
                $semester['componentNote'] = $componentDetail['componentNote'];
                $semester['calculationNote'] = $componentDetail['calculationNote'];
                $semester['isSimulation'] = $componentDetail['isSimulation'];
            }
            $periods[$academicYear]['totalAmount'] += (float) $invoice->amount;
            $periods[$academicYear]['paidAmount'] += $payment['paidAmount'];
            $periods[$academicYear]['unpaidAmount'] += $payment['remainingAmount'];
            unset($semester);
        }

        return collect($periods)->sortByDesc('sort')->map(function (array $period): array {
            $period['status'] = $period['unpaidAmount'] <= 0 ? 'Lunas' : ($period['paidAmount'] > 0 ? 'Sebagian Lunas' : 'Belum Lunas');
            foreach ($period['semesters'] as &$semester) {
                $semester['status'] = $semester['totalAmount'] <= 0 ? 'Belum tersedia' : ($semester['unpaidAmount'] <= 0 ? 'Lunas' : ($semester['paidAmount'] > 0 ? 'Sebagian Lunas' : 'Belum Lunas'));
            }
            return $period;
        })->all();
    }

    private function displaySemester(string $label): array
    {
        return ['label' => $label, 'invoices' => [], 'components' => [], 'calculated_total' => 0.0, 'componentNote' => null, 'calculationNote' => null, 'totalAmount' => 0.0, 'paidAmount' => 0.0, 'unpaidAmount' => 0.0, 'status' => 'Belum tersedia', 'isSimulation' => false];
    }

    /** @return array<int, array{heading: string, items: array<int, array{label: string, amount: float}>}> */
    private function feeSections(): array
    {
        $items = PaymentFeeItem::query()
            ->where('foundation_id', Foundation::query()->orderBy('id')->value('id'))
            ->where('section', PaymentFeeItem::SECTION_DUES)
            ->ordered()
            ->get();

        return [[
            'heading' => 'IURAN',
            'items' => $items->map(fn (PaymentFeeItem $item): array => [
                'label' => $item->label,
                'amount' => (float) $item->amount,
            ])->values()->all(),
        ]];
    }
}
