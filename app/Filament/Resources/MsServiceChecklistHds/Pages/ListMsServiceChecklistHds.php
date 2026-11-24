<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Pages;

use App\Filament\Resources\MsServiceChecklistHds\MsServiceChecklistHdResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMsServiceChecklistHds extends ListRecords
{
    protected static string $resource = MsServiceChecklistHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
