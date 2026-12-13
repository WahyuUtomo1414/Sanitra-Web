<?php

namespace App\Filament\Resources\MsBastItems\Pages;

use App\Enums\AutoCodePrefix;
use App\Filament\Resources\MsBastItems\MsBastItemResource;
use App\Services\Shared\GenerateCodeService;
use Filament\Resources\Pages\CreateRecord;

class CreateMsBastItem extends CreateRecord
{
    protected static string $resource = MsBastItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = app(GenerateCodeService::class)->next(AutoCodePrefix::MsBastItem);

        return $data;
    }
}
