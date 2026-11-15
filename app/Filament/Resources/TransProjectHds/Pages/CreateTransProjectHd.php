<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Services\Project\CreateProjectFromSalesOrderService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransProjectHd extends CreateRecord
{
    protected static string $resource = TransProjectHdResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $order = TransSalesOrderHd::query()->findOrFail($data['order_hd_id']);

        try {
            return app(CreateProjectFromSalesOrderService::class)->execute($order, $data);
        } catch (DomainException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
            $this->halt();

            return new TransProjectHd;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
