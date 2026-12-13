<?php

namespace App\Filament\Resources\MsBastTemplates\Pages;

use App\Exports\FilamentTableExcelExport;
use App\Filament\Resources\MsBastTemplates\MsBastTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Size;
use Maatwebsite\Excel\Excel;
use pxlrbt\FilamentExcel\Actions\ExportAction;

class ListMsBastTemplates extends ListRecords
{
    protected static string $resource = MsBastTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ExportAction::make()
                ->label('Unduh Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->button()
                ->outlined()
                ->color('success')
                ->size(Size::Medium)
                ->tooltip('Unduh data sesuai filter dalam format Excel (.xlsx)')
                ->exports([
                    FilamentTableExcelExport::make()
                        ->fromTable()
                        ->withFilename('msbasttemplates-'.now()->format('Ymd'))
                        ->withWriterType(Excel::XLSX),
                ]),
        ];
    }
}
