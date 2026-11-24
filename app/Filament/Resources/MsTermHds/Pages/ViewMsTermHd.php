<?php

namespace App\Filament\Resources\MsTermHds\Pages;

use App\Filament\Resources\MsTermHds\MsTermHdResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMsTermHd extends ViewRecord
{
    protected static string $resource = MsTermHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
