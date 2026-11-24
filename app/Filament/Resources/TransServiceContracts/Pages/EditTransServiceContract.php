<?php

namespace App\Filament\Resources\TransServiceContracts\Pages;

use App\Filament\Resources\TransServiceContracts\Schemas\TransServiceContractForm;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceContract;
use App\Services\ServiceContract\UpdateServiceContractService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditTransServiceContract extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransServiceContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var TransServiceContract $record */
        $record = $this->getRecord();
        $data['start_date'] = $record->start_date->toDateString();
        $data['duration_months'] = $record->period_count;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var TransServiceContract $record */
        $data['end_date'] = TransServiceContractForm::endDate($data['start_date'], $data['duration_months']);

        try {
            return app(UpdateServiceContractService::class)->execute($record, $data);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();

            return $record;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
