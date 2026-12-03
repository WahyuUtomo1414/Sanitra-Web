<?php

namespace App\Filament\Resources\MsStatuses\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsStatuses\MsStatusResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsStatus extends EditRecord
{
    protected static string $resource = MsStatusResource::class;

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
