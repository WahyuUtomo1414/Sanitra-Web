<?php

namespace App\Filament\Resources\MsTermHds\Pages;

use App\Enums\AutoCodePrefix;
use App\Filament\Resources\MsTermHds\MsTermHdResource;
use App\Services\Shared\GenerateCodeService;
use Filament\Resources\Pages\CreateRecord;

class CreateMsTermHd extends CreateRecord
{
    protected static string $resource = MsTermHdResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = app(GenerateCodeService::class)->next(AutoCodePrefix::MsTerm);

        return $data;
    }
}
