<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Filament\Resources\TransBasts\TransBastResource;
use App\Services\Bast\UpdateBastService;
use DomainException;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTransBast extends EditRecord
{
    protected static string $resource = TransBastResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(UpdateBastService::class)->execute($record, $data);
        } catch (DomainException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
            $this->halt();

            return $record;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
