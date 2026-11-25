<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Pages;

use App\Filament\Resources\MsServiceChecklistHds\MsServiceChecklistHdResource;
use App\Traits\TouchesHeaderAfterDetailSave;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsServiceChecklistHd extends EditRecord
{
    use TouchesHeaderAfterDetailSave;

    protected static string $resource = MsServiceChecklistHdResource::class;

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
