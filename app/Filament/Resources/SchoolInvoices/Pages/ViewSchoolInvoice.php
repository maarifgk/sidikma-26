<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewSchoolInvoice extends ViewRecord
{
    protected static string $resource = SchoolInvoiceResource::class;

    public function getTitle(): string
    {
        return 'Detail Invoice';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.app.resources.school-invoices.detail')
                ->viewData(fn (): array => [
                    'invoice' => $invoice = $this->getRecord(),
                    'iuranDetail' => $this->iuranDetail($invoice),
                    'backUrl' => SchoolInvoiceResource::getUrl('index', panel: 'app', isAbsolute: false),
                    'paymentReceiptUrl' => $this->paymentReceiptUrl($invoice),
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

        $period = $invoice->due_date === null
            ? (string) $invoice->academic_year
            : ((int) $invoice->due_date->format('n') <= 6
                ? 'Januari – Juni '.$invoice->due_date->format('Y')
                : 'Juli – Desember '.$invoice->due_date->format('Y'));
        $amount = (float) $invoice->amount;
        $isPaid = $invoice->status === PaymentInvoice::STATUS_PAID;

        return [
            'periodLabel' => (string) $invoice->academic_year,
            'semesterLabel' => $invoice->due_date === null ? null : ((int) $invoice->due_date->format('n') <= 6
                ? 'Januari - Juni '.$invoice->due_date->format('Y')
                : 'Juli - Desember '.$invoice->due_date->format('Y')),
            'components' => [[
                'component' => $invoice->description ?: 'IURAN',
                'population' => null,
                'rate' => null,
                'subtotal' => $amount,
            ]],
            'componentNote' => 'Rincian pembentuk invoice historis belum tersedia; nominal komponen mengikuti nominal invoice tersimpan.',
            'totalCalculation' => $amount,
            'invoiceAmount' => $amount,
            'paidAmount' => $isPaid ? $amount : 0.0,
            'remainingAmount' => $isPaid ? 0.0 : $amount,
        ];
    }

    private function paymentReceiptUrl(PaymentInvoice $invoice): ?string
    {
        if ($invoice->status !== PaymentInvoice::STATUS_PAID) {
            return null;
        }

        return $invoice->transactions()
            ->where('status', PaymentTransaction::STATUS_PAID)
            ->whereNotNull('receipt_url')
            ->latest('transacted_at')
            ->value('receipt_url');
    }
}
