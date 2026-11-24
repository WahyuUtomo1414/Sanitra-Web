<?php

namespace App\Filament\Resources\TransServiceContracts\Pages;

use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransServiceContracts extends ListRecords
{
    protected static string $resource = TransServiceContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
