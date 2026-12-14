<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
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
                ->viewData(fn (): array => ['invoice' => $this->getRecord()]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
