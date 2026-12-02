<?php

namespace App\Filament\Resources\MsClients\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsClients\MsClientResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsClient extends EditRecord
{
    protected static string $resource = MsClientResource::class;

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
