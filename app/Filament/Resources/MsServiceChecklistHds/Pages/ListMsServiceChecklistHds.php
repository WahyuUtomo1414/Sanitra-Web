<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Pages;

use App\Filament\Resources\MsServiceChecklistHds\MsServiceChecklistHdResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMsServiceChecklistHds extends ListRecords
{
    protected static string $resource = MsServiceChecklistHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewSheet')
                ->label('Lihat Tampilan LKH')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->url(MsServiceChecklistHdResource::getUrl('sheet')),
            CreateAction::make(),
        ];
    }
}
