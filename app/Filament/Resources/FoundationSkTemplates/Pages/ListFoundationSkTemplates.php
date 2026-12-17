<?php
namespace App\Filament\Resources\FoundationSkTemplates\Pages;
use App\Filament\Admin\Pages\FoundationSkGenerate;
use App\Filament\Resources\FoundationSkTemplates\FoundationSkTemplateResource;
use Filament\Actions\{Action,CreateAction};
use Filament\Resources\Pages\ListRecords;
class ListFoundationSkTemplates extends ListRecords {
 protected static string $resource=FoundationSkTemplateResource::class;
 protected function getHeaderActions():array{return [Action::make('generate')->label('Generate SK')->icon('heroicon-o-document-arrow-down')->color('gray')->visible(fn():bool=>FoundationSkGenerate::canAccess())->url(fn():string=>FoundationSkGenerate::getUrl(panel:'admin',isAbsolute:false)),CreateAction::make()->label('Buat Template')];}
 public function getSubheading():?string{return 'Kelola desain template SK Yayasan. Setelah template siap, lanjutkan ke Generate SK untuk mengatur nomor dan membuat dokumen.';}
}
