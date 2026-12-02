<?php

namespace App\Filament\Resources\MsUnits\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsUnits\MsUnitResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsUnit extends EditRecord
{
    protected static string $resource = MsUnitResource::class;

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
