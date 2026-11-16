<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use Filament\Actions\Action;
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
            Action::make('createBast')->label('Buat BAST')->icon('heroicon-o-document-plus')
                ->authorize('Create:TransBast')
                ->visible(fn (): bool => $this->record->status?->code !== ProjectStatus::Cancelled->value)
                ->url(fn (): string => TransBastResource::getUrl('create', ['project' => $this->record->getKey()])),
        ];
    }
}
