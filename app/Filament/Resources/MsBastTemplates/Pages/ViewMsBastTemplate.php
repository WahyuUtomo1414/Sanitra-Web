<?php

namespace App\Filament\Resources\MsBastTemplates\Pages;

use App\Filament\Resources\MsBastTemplates\MsBastTemplateResource;
use App\Services\Bast\BastPdfDataService;
use App\Traits\NotifiesServiceErrors;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewMsBastTemplate extends ViewRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsBastTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printBlank')->label('Cetak Form Kosong')->icon('heroicon-o-printer')
                ->color('gray')->outlined()
                ->tooltip('Form BAST kosong dari template ini untuk diisi tangan.')
                ->action(function (Action $action) {
                    Gate::authorize('view', $this->record);
                    $data = $this->runServiceAction($action, fn (): array => app(BastPdfDataService::class)->template($this->record));

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.bast', $data)->setPaper('a4', 'portrait')->output()),
                        'Form-'.$this->record->code.'.pdf',
                    );
                }),
            EditAction::make(),
        ];
    }
}
