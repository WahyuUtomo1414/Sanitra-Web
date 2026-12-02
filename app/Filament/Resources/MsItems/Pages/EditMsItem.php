<?php

namespace App\Filament\Resources\MsItems\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsItems\MsItemResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsItem extends EditRecord
{
    protected static string $resource = MsItemResource::class;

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
