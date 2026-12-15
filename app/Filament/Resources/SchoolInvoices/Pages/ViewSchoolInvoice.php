<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\EducatorRecap;
use App\Models\PaymentFeeItem;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\StudentEnrollment;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewSchoolInvoice extends ViewRecord
{
    protected static string $resource = SchoolInvoiceResource::class;

    public function getTitle(): string
    {
        return 'Detail Rincian Tagihan';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.app.resources.school-invoices.detail')
                ->viewData(fn (): array => [
                    'invoice' => $invoice = $this->getRecord(),
                    'iuranDetail' => $this->iuranDetail($invoice),
                    'backUrl' => SchoolInvoiceResource::getUrl('index', panel: 'app', isAbsolute: false),
                    'paymentProofUrl' => $this->paymentProofUrl($invoice),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /** @return array<string, mixed>|null */
    private function iuranDetail(PaymentInvoice $invoice): ?array
    {
        if (! str_contains(strtolower((string) $invoice->description), 'iuran')) {
            return null;
        }

        $amount = (float) $invoice->amount;
        $isPaid = $invoice->status === PaymentInvoice::STATUS_PAID;
        $calculation = $this->calculateIuran($invoice);

        return [
            'periodLabel' => $invoice->due_date === null
                ? (string) $invoice->academic_year
                : ((int) $invoice->due_date->format('Y') - 1).'/'.$invoice->due_date->format('Y'),
            'semesterLabel' => $invoice->due_date === null ? null : ((int) $invoice->due_date->format('n') <= 6
                ? 'Januari - Juni '.$invoice->due_date->format('Y')
                : 'Juli - Desember '.$invoice->due_date->format('Y')),
            'components' => $calculation['components'],
            'componentNote' => $calculation['componentNote'],
            'calculationNote' => $calculation['calculationNote'],
            'isSimulation' => $calculation['isSimulation'],
            'totalCalculation' => $calculation['totalCalculation'],
            'calculationDifference' => $calculation['totalCalculation'] - $amount,
            'invoiceAmount' => $amount,
            'paidAmount' => $isPaid ? $amount : 0.0,
            'remainingAmount' => $isPaid ? 0.0 : $amount,
        ];
    }

    /** @return array{components: array<int, array{component: string, population: int|null, rate: float|null, subtotal: float|null}>, componentNote: string, calculationNote: string, isSimulation: bool, totalCalculation: float} */
    private function calculateIuran(PaymentInvoice $invoice): array
    {
        $school = $invoice->school;
        $feeItems = $school === null
            ? collect()
            : PaymentFeeItem::query()
                ->where('foundation_id', $school->foundation_id)
                ->where('section', PaymentFeeItem::SECTION_DUES)
                ->ordered()
                ->get();

        if ($school === null || $feeItems->isEmpty()) {
            return [
                'components' => [[
                    'component' => $invoice->description ?: 'IURAN',
                    'population' => null,
                    'rate' => null,
                    'subtotal' => (float) $invoice->amount,
                ]],
                'componentNote' => 'Rincian pembentuk invoice historis belum tersedia; nominal komponen mengikuti nominal invoice tersimpan.',
                'calculationNote' => 'Belum ada pedoman tarif IURAN yang tersedia untuk perhitungan.',
                'isSimulation' => false,
                'totalCalculation' => (float) $invoice->amount,
            ];
        }

        $studentEnrollment = StudentEnrollment::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year', $invoice->academic_year)
            ->latest('id')
            ->first()
            ?? StudentEnrollment::query()
                ->where('school_id', $school->getKey())
                ->latest('id')
                ->first();
        $educatorRecap = EducatorRecap::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year', $invoice->academic_year)
            ->latest('id')
            ->first()
            ?? EducatorRecap::query()
                ->where('school_id', $school->getKey())
                ->latest('id')
                ->first();

        $components = $feeItems->map(function (PaymentFeeItem $feeItem) use ($school, $studentEnrollment, $educatorRecap): array {
            $population = $this->populationForFee($feeItem, $school, $studentEnrollment, $educatorRecap);
            $rate = (float) $feeItem->amount;

            return [
                'component' => $feeItem->label,
                'population' => $population,
                'rate' => $rate,
                'subtotal' => $population === null ? null : $population * $rate,
            ];
        })->values()->all();
        $knownSubtotals = collect($components)
            ->pluck('subtotal')
            ->filter(fn (mixed $subtotal): bool => $subtotal !== null);
        $hasIncompletePopulation = collect($components)
            ->contains(fn (array $component): bool => $component['population'] === null);

        return [
            'components' => $components,
            'componentNote' => 'Simulasi berdasarkan data terkini; rincian pembentuk invoice historis tidak tersimpan pada PaymentInvoice.'
                .($hasIncompletePopulation ? ' Sebagian kategori belum dapat dipetakan dari data Kelembagaan.' : ''),
            'calculationNote' => 'Tarif dihitung satu kali untuk periode invoice karena PaymentFeeItem belum menyimpan satuan bulanan atau semester.',
            'isSimulation' => true,
            'totalCalculation' => (float) $knownSubtotals->sum(),
        ];
    }

    private function populationForFee(PaymentFeeItem $feeItem, School $school, ?StudentEnrollment $students, ?EducatorRecap $educators): ?int
    {
        $label = strtolower((string) $feeItem->label);

        if (str_contains($label, 'siswa') || str_contains($label, 'peserta didik')) {
            $schoolLevel = strtoupper((string) $school->school_level);

            if (str_contains($label, 'ibtidaiyah') && ! in_array($schoolLevel, ['MI', 'SD'], true)) {
                return 0;
            }

            if ((str_contains($label, 'tsanawiyah') || str_contains($label, 'smp')) && ! in_array($schoolLevel, ['MTS', 'SMP'], true)) {
                return 0;
            }

            return $students?->total;
        }

        if (! str_contains($label, 'guru') && ! str_contains($label, 'pendidik') && ! str_contains($label, 'asn') && ! str_contains($label, 'yayasan')) {
            return null;
        }

        if (str_contains($label, 'asn')) {
            return str_contains($label, 'belum') ? $educators?->asn_uncertified : (str_contains($label, 'sertif') ? $educators?->asn_certified : null);
        }

        if (str_contains($label, 'inpassing')) {
            return $educators?->foundation_certified_inpassing;
        }

        if (str_contains($label, 'yayasan') && (str_contains($label, 'belum') || str_contains($label, 'non sertif'))) {
            return $educators?->foundation_uncertified;
        }

        return null;
    }

    private function paymentProofUrl(PaymentInvoice $invoice): ?string
    {
        if ($invoice->status === PaymentInvoice::STATUS_UNPAID) {
            return route('school-invoices.proof', $invoice);
        }

        if ($invoice->status !== PaymentInvoice::STATUS_PAID
            || ($invoice->paid_at === null && ! $invoice->transactions()->where('status', PaymentTransaction::STATUS_PAID)->exists())) {
            return null;
        }

        return route('school-invoices.proof', $invoice);
    }
}
