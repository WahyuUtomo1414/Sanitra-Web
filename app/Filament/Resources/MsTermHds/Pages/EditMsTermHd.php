<?php

namespace App\Filament\Resources\MsTermHds\Pages;

use App\Filament\Resources\MsTermHds\MsTermHdResource;
use App\Traits\TouchesHeaderAfterDetailSave;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsTermHd extends EditRecord
{
    use TouchesHeaderAfterDetailSave;

    protected static string $resource = MsTermHdResource::class;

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
