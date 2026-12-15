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

        foreach (SchoolInvoiceResource::getEloquentQuery()->with('school')->get() as $invoice) {
            if (! str_contains(strtolower((string) $invoice->description), 'iuran')) {
                continue;
            }

            $calendarYear = $invoice->due_date?->year;
            $academicYear = $calendarYear !== null ? ($calendarYear - 1).'/'.$calendarYear : (string) $invoice->academic_year;
            $semesterKey = $invoice->due_date === null ? 'unknown' : ((int) $invoice->due_date->format('n') <= 6 ? 'jan-jun' : 'jul-dec');
            $periods[$academicYear] ??= [
                'label' => $academicYear,
                'schoolName' => $invoice->school?->name ?? '-',
                'sort' => (int) substr($academicYear, 0, 4),
                'totalAmount' => 0.0,
                'paidAmount' => 0.0,
                'unpaidAmount' => 0.0,
                'invoices' => [],
                'semesters' => [
                    'jan-jun' => $this->displaySemester('JANUARI - JUNI '.($calendarYear ?? '-')),
                    'jul-dec' => $this->displaySemester('JULI - DESEMBER '.($calendarYear ?? '-')),
                    'unknown' => $this->displaySemester('PERIODE TIDAK TERSEDIA'),
                ],
            ];

            $isPaid = $invoice->status === PaymentInvoice::STATUS_PAID;
            $amount = (float) $invoice->amount;
            $semester = &$periods[$academicYear]['semesters'][$semesterKey];
            $semester['invoices'][] = [
                'invoiceNumber' => $invoice->invoice_number,
                'description' => $invoice->description ?: 'IURAN',
                'amount' => $amount,
                'paidAmount' => $isPaid ? $amount : 0.0,
                'remainingAmount' => $isPaid ? 0.0 : $amount,
                'status' => $invoice->status,
                'viewUrl' => SchoolInvoiceResource::getUrl('view', ['record' => $invoice], panel: 'app', isAbsolute: false),
                'proofUrl' => $invoice->status === PaymentInvoice::STATUS_UNPAID
                    ? route('school-invoices.proof', $invoice)
                    : ($isPaid && ($invoice->paid_at !== null || $invoice->transactions()->where('status', PaymentTransaction::STATUS_PAID)->exists())
                        ? route('school-invoices.proof', $invoice)
                        : null),
            ];
            $periods[$academicYear]['invoices'][] = $semester['invoices'][array_key_last($semester['invoices'])];
            $semester['totalAmount'] += $amount;
            $semester[$isPaid ? 'paidAmount' : 'unpaidAmount'] += $amount;
            if ($semester['components'] === []) {
                $semester['components'] = $this->displayIuranComponents($invoice);
                $semester['calculated_total'] = (float) collect($semester['components'])
                    ->pluck('subtotal')
                    ->filter(fn (mixed $subtotal): bool => $subtotal !== null)
                    ->sum();
            }
            $periods[$academicYear]['totalAmount'] += $amount;
            $periods[$academicYear][$isPaid ? 'paidAmount' : 'unpaidAmount'] += $amount;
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
        return ['label' => $label, 'invoices' => [], 'components' => [], 'calculated_total' => 0.0, 'totalAmount' => 0.0, 'paidAmount' => 0.0, 'unpaidAmount' => 0.0, 'status' => 'Belum tersedia', 'is_simulation' => true];
    }

    private function displayIuranComponents(PaymentInvoice $invoice): array
    {
        $school = $invoice->school;
        if ($school === null) {
            return [];
        }
        $fees = PaymentFeeItem::query()->where('foundation_id', $school->foundation_id)->where('section', PaymentFeeItem::SECTION_DUES)->ordered()->get();
        $students = \App\Models\StudentEnrollment::query()->where('school_id', $school->id)->where('academic_year', $invoice->academic_year)->latest('id')->first()
            ?? \App\Models\StudentEnrollment::query()->where('school_id', $school->id)->latest('id')->first();
        $educators = \App\Models\EducatorRecap::query()->where('school_id', $school->id)->where('academic_year', $invoice->academic_year)->latest('id')->first()
            ?? \App\Models\EducatorRecap::query()->where('school_id', $school->id)->latest('id')->first();
        return $fees->map(function (PaymentFeeItem $fee) use ($school, $students, $educators): array {
            $label = strtolower((string) $fee->label);
            $population = null;
            if (str_contains($label, 'siswa') || str_contains($label, 'peserta didik')) {
                $schoolLevel = strtoupper((string) $school->school_level);
                if (str_contains($label, 'ibtidaiyah') && in_array($schoolLevel, ['MI', 'SD'], true)) {
                    $population = $students?->total;
                } elseif ((str_contains($label, 'tsanawiyah') || str_contains($label, 'smp')) && in_array($schoolLevel, ['MTS', 'SMP'], true)) {
                    $population = $students?->total;
                }
            }
            if (str_contains($label, 'asn')) {
                $population = str_contains($label, 'belum') ? $educators?->asn_uncertified : $educators?->asn_certified;
            } elseif (str_contains($label, 'inpassing')) {
                $population = $educators?->foundation_certified_inpassing;
            } elseif (str_contains($label, 'yayasan') && (str_contains($label, 'belum') || str_contains($label, 'non sertif'))) {
                $population = $educators?->foundation_uncertified;
            }
            $rate = (float) $fee->amount;
            return ['component' => $fee->label, 'population' => $population, 'rate' => $rate, 'subtotal' => $population === null ? null : $population * $rate];
        })->values()->all();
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
