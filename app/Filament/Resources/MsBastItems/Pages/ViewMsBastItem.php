<?php

namespace App\Filament\Resources\MsBastItems\Pages;

use App\Filament\Resources\MsBastItems\MsBastItemResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMsBastItem extends ViewRecord
{
    protected static string $resource = MsBastItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
