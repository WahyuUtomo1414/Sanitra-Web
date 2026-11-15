<?php

namespace App\Filament\Resources\MsBastTemplates\Pages;

use App\Filament\Resources\MsBastTemplates\MsBastTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsBastTemplate extends EditRecord
{
    protected static string $resource = MsBastTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
