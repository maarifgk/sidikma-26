<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Services\Payments\IuranInvoiceDetailService;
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

        $invoice->loadMissing(['school', 'transactions']);
        $detailService = app(IuranInvoiceDetailService::class);
        $period = $detailService->periodFor($invoice);
        $components = $detailService->componentsFor($invoice, $period['academicYear']);
        $payment = $detailService->paymentSummary($invoice);
        $amount = (float) $invoice->amount;

        return [
            'periodLabel' => $period['academicYear'],
            'semesterLabel' => $period['label'],
            'components' => $components['components'],
            'componentNote' => $components['componentNote'],
            'calculationNote' => $components['calculationNote'],
            'isSimulation' => $components['isSimulation'],
            'totalCalculation' => $components['totalCalculation'],
            'calculationDifference' => $components['totalCalculation'] - $amount,
            'invoiceAmount' => $amount,
            'paidAmount' => $payment['paidAmount'],
            'remainingAmount' => $payment['remainingAmount'],
            'statusLabel' => $payment['statusLabel'],
        ];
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
