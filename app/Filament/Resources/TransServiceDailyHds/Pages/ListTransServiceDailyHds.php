<?php

namespace App\Filament\Resources\TransServiceDailyHds\Pages;

use App\Filament\Pages\ServiceDailyReportPage;
use App\Filament\Resources\TransServiceDailyHds\TransServiceDailyHdResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListTransServiceDailyHds extends ListRecords
{
    protected static string $resource = TransServiceDailyHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fill')->label('Isi LKH')->icon('heroicon-o-pencil-square')
                ->visible(fn (): bool => Gate::allows('Fill:TransServiceDailyHd'))
                ->url(ServiceDailyReportPage::getUrl()),
        ];
    }
}
