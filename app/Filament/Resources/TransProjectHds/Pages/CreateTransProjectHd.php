<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Support\Features;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTransProjectHd extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransProjectHdResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $order = TransSalesOrderHd::query()->findOrFail($data['order_hd_id']);

        try {
            return app(CreateProjectFromSalesOrderService::class)->execute($order, $data);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();

            return new TransProjectHd;
        }
    }

    protected function getRedirectUrl(): string
    {
        // Paket B: langkah berikutnya project Konstruksi berplanning adalah menyusun planning.
        $page = Features::constructionPlanning() && $this->record->isConstruction() ? 'planning' : 'view';

        return static::getResource()::getUrl($page, ['record' => $this->record]);
    }
}
