<?php

namespace App\Filament\Resources\TransServiceContracts\Pages;

use App\Filament\Resources\TransServiceContracts\Schemas\TransServiceContractForm;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransProjectHd;
use App\Services\ServiceContract\CreateServiceContractService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTransServiceContract extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransServiceContractResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $project = TransProjectHd::query()->findOrFail($data['project_hd_id']);
        $data['end_date'] = TransServiceContractForm::endDate($data['start_date'], $data['duration_months']);

        try {
            return app(CreateServiceContractService::class)->execute($project, $data);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
