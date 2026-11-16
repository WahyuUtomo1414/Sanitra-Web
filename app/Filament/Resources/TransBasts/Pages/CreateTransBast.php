<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Filament\Resources\TransBasts\TransBastResource;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Bast\CreateBastService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransBast extends CreateRecord
{
    protected static string $resource = TransBastResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $project = TransProjectHd::query()->findOrFail($data['project_id']);

        try {
            return app(CreateBastService::class)->execute($project, $data);
        } catch (DomainException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
            $this->halt();

            return new TransBast;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
