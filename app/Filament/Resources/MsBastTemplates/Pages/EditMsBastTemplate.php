<?php

namespace App\Filament\Resources\MsBastTemplates\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsBastTemplates\MsBastTemplateResource;
use App\Traits\TouchesHeaderAfterDetailSave;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMsBastTemplate extends EditRecord
{
    use TouchesHeaderAfterDetailSave;

    protected static string $resource = MsBastTemplateResource::class;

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
