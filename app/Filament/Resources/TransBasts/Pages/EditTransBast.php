<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Filament\Resources\TransBasts\TransBastResource;
use App\Services\Bast\UpdateBastService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditTransBast extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransBastResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(UpdateBastService::class)->execute($record, $data);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();

            return $record;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
