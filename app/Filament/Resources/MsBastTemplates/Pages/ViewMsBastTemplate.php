<?php

namespace App\Filament\Resources\MsBastTemplates\Pages;

use App\Filament\Resources\MsBastTemplates\MsBastTemplateResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMsBastTemplate extends ViewRecord
{
    protected static string $resource = MsBastTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
