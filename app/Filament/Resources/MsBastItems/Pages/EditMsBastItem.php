<?php

namespace App\Filament\Resources\MsBastItems\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsBastItems\MsBastItemResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsBastItem extends EditRecord
{
    protected static string $resource = MsBastItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ReferencedMasterAction::guard(DeleteAction::make()),
            ReferencedMasterAction::guard(ForceDeleteAction::make()),
            RestoreAction::make(),
        ];
    }
}
