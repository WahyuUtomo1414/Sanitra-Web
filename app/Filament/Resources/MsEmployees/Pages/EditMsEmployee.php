<?php

namespace App\Filament\Resources\MsEmployees\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsEmployees\MsEmployeeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsEmployee extends EditRecord
{
    protected static string $resource = MsEmployeeResource::class;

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
