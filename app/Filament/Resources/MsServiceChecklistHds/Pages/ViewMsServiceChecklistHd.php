<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Pages;

use App\Filament\Resources\MsServiceChecklistHds\MsServiceChecklistHdResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMsServiceChecklistHd extends ViewRecord
{
    protected static string $resource = MsServiceChecklistHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
