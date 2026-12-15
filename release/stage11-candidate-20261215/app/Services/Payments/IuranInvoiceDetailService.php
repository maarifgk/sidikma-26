<?php

namespace App\Services\Payments;

use App\Models\EducatorRecap;
use App\Models\PaymentFeeItem;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;

final class IuranInvoiceDetailService
{
    public const SEMESTER_JANUARY_JUNE = 'jan-jun';

    public const SEMESTER_JULY_DECEMBER = 'jul-dec';

    public const SEMESTER_UNKNOWN = 'unknown';

    /** @return array{key: string, academicYear: string, calendarYear: int|null, semesterKey: string, label: string, sort: int} */
    public function periodFor(PaymentInvoice $invoice): array
    {
        [$calendarYear, $semesterKey] = $this->periodFromInvoice($invoice);
        $academicYear = $calendarYear !== null
            ? $this->academicYearForCalendarYear($calendarYear)
            : trim((string) $invoice->academic_year);

        if ($academicYear === '') {
            $academicYear = 'Tahun ajaran tidak tercatat';
        }

        $label = match ($semesterKey) {
            self::SEMESTER_JANUARY_JUNE => 'JANUARI - JUNI '.($calendarYear ?? $academicYear),
            self::SEMESTER_JULY_DECEMBER => 'JULI - DESEMBER '.($calendarYear ?? $academicYear),
            default => 'PERIODE BELUM TERCATAT - TAHUN AJARAN '.$academicYear,
        };

        $startYear = (int) preg_replace('/[^0-9].*$/', '', $academicYear);
        $sort = $calendarYear !== null
            ? ($calendarYear * 10) + ($semesterKey === self::SEMESTER_JULY_DECEMBER ? 2 : 1)
            : ($startYear > 0 ? $startYear * 10 : 0);

        return [
            'key' => $academicYear,
            'academicYear' => $academicYear,
            'calendarYear' => $calendarYear,
            'semesterKey' => $semesterKey,
            'label' => $label,
            'sort' => $sort,
        ];
    }

    public function academicYearForCalendarYear(int $calendarYear): string
    {
        return ($calendarYear - 1).'/'.$calendarYear;
    }

    /** @return array{components: array<int, array{component: string, population: int|null, rate: float, subtotal: float|null}>, componentNote: string, calculationNote: string, isSimulation: bool, totalCalculation: float} */
    public function componentsFor(PaymentInvoice $invoice, ?string $academicYear = null): array
    {
        $school = $invoice->relationLoaded('school') ? $invoice->school : $invoice->school()->first();
        $academicYear = trim((string) ($academicYear ?? $invoice->academic_year));

        if (! $school instanceof School) {
            return $this->emptyComponents('Sekolah invoice tidak tersedia; rincian komponen tidak dapat dipetakan.');
        }

        $fees = PaymentFeeItem::query()
            ->where('foundation_id', $school->foundation_id)
            ->where('section', PaymentFeeItem::SECTION_DUES)
            ->ordered()
            ->get()
            ->filter(fn (PaymentFeeItem $fee): bool => $this->isRelevantForSchool($fee, $school))
            ->values();

        if ($fees->isEmpty()) {
            return $this->emptyComponents('Data komponen IURAN pada Info Pembayaran belum tersedia. Nominal invoice resmi tetap mengikuti data tersimpan.');
        }

        $students = $academicYear === '' ? null : StudentEnrollment::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year', $academicYear)
            ->latest('id')
            ->first();
        $educators = $academicYear === '' ? null : EducatorRecap::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year', $academicYear)
            ->latest('id')
            ->first();

        $components = $fees->map(function (PaymentFeeItem $fee) use ($school, $students, $educators): array {
            $population = $this->populationForFee($fee, $school, $students, $educators);
            $rate = (float) $fee->amount;

            return [
                'component' => $fee->label,
                'population' => $population,
                'rate' => $rate,
                'subtotal' => $population === null ? null : $population * $rate,
            ];
        })->all();
        $knownSubtotals = collect($components)
            ->pluck('subtotal')
            ->filter(fn (mixed $subtotal): bool => $subtotal !== null);
        $hasIncompletePopulation = collect($components)
            ->contains(fn (array $component): bool => $component['population'] === null);

        return [
            'components' => $components,
            'componentNote' => 'Komponen bersumber dari Info Pembayaran dan Data Kelembagaan tahun ajaran '.$academicYear.'.'
                .($hasIncompletePopulation ? ' Data Kelembagaan yang cocok untuk sebagian komponen belum tersedia; nilai tersebut tidak diperkirakan.' : ''),
            'calculationNote' => 'Total komponen hanya menjumlahkan data yang memiliki jumlah dan tarif. Nominal invoice resmi tidak diubah.',
            'isSimulation' => true,
            'totalCalculation' => (float) $knownSubtotals->sum(),
        ];
    }

    /** @return array{paidAmount: float, remainingAmount: float, statusLabel: string} */
    public function paymentSummary(PaymentInvoice $invoice): array
    {
        $amount = (float) $invoice->amount;
        $isPaid = $invoice->status === PaymentInvoice::STATUS_PAID;
        $transactions = $invoice->relationLoaded('transactions')
            ? $invoice->transactions
            : ($invoice->getKey() === null ? collect() : $invoice->transactions()->get());
        $paidAmount = $isPaid
            ? $amount
            : (float) $transactions
                ->where('status', PaymentTransaction::STATUS_PAID)
                ->sum(fn (PaymentTransaction $transaction): float => (float) $transaction->amount);

        return [
            'paidAmount' => $paidAmount,
            'remainingAmount' => max(0.0, $amount - $paidAmount),
            'statusLabel' => $isPaid ? 'Lunas' : ($paidAmount > 0 ? 'Sebagian Lunas' : 'Belum Lunas'),
        ];
    }

    /** @return array{0: int|null, 1: string} */
    private function periodFromInvoice(PaymentInvoice $invoice): array
    {
        $dueDate = $invoice->due_date;
        if ($dueDate instanceof CarbonInterface) {
            return [
                $dueDate->year,
                $dueDate->month <= 6 ? self::SEMESTER_JANUARY_JUNE : self::SEMESTER_JULY_DECEMBER,
            ];
        }

        $description = strtolower((string) $invoice->description);
        $calendarYear = null;
        if (preg_match('/\b(20\d{2})\b/', $description, $matches) === 1) {
            $calendarYear = (int) $matches[1];
        }

        if ($calendarYear === null) {
            return [null, self::SEMESTER_UNKNOWN];
        }

        if (str_contains($description, 'januari') || str_contains($description, 'februari') || str_contains($description, 'maret') || str_contains($description, 'april') || str_contains($description, 'mei') || str_contains($description, 'juni')) {
            return [$calendarYear, self::SEMESTER_JANUARY_JUNE];
        }

        if (str_contains($description, 'juli') || str_contains($description, 'agustus') || str_contains($description, 'september') || str_contains($description, 'oktober') || str_contains($description, 'november') || str_contains($description, 'desember')) {
            return [$calendarYear, self::SEMESTER_JULY_DECEMBER];
        }

        return [$calendarYear, self::SEMESTER_UNKNOWN];
    }

    private function isRelevantForSchool(PaymentFeeItem $fee, School $school): bool
    {
        $label = strtolower((string) $fee->label);
        $schoolLevel = strtoupper((string) $school->school_level);

        if (str_contains($label, 'ibtidaiyah') && ! in_array($schoolLevel, ['MI', 'SD'], true)) {
            return false;
        }

        if ((str_contains($label, 'tsanawiyah') || str_contains($label, 'smp')) && ! in_array($schoolLevel, ['MTS', 'SMP'], true)) {
            return false;
        }

        return true;
    }

    private function populationForFee(PaymentFeeItem $fee, School $school, ?StudentEnrollment $students, ?EducatorRecap $educators): ?int
    {
        $label = strtolower((string) $fee->label);

        if (str_contains($label, 'siswa') || str_contains($label, 'peserta didik')) {
            return $students?->total;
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

    /** @return array{components: array<int, array{component: string, population: int|null, rate: float, subtotal: float|null}>, componentNote: string, calculationNote: string, isSimulation: bool, totalCalculation: float} */
    private function emptyComponents(string $note): array
    {
        return [
            'components' => [],
            'componentNote' => $note,
            'calculationNote' => 'Tidak ada subtotal komponen yang dapat dihitung tanpa sumber data yang cocok. Nominal invoice resmi tidak diubah.',
            'isSimulation' => false,
            'totalCalculation' => 0.0,
        ];
    }
}
