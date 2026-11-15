<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTransProjectHd extends ViewRecord
{
    protected static string $resource = TransProjectHdResource::class;

    public function getSubheading(): ?string
    {
        return $this->record->status?->code === ProjectStatus::Blocked->value
            ? 'Project terkendala. Selesaikan kendala untuk melanjutkan.'
            : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
