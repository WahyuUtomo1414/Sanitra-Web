<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Filament\Resources\TransProjectHds\Schemas\TransProjectHdForm;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTransProjectHd extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransProjectHdResource::class;

    /** SO yang datang dari tombol "Buat Project" langsung menampilkan klien, perusahaan, dan tipenya. */
    protected function afterFill(): void
    {
        $this->data = [...$this->data, ...TransProjectHdForm::orderDetails($this->data['order_hd_id'] ?? null)];
    }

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
        // Paket B: langkah berikutnya project Konstruksi adalah menyusun planning.
        $page = $this->record->isConstruction() ? 'planning' : 'view';

        return static::getResource()::getUrl($page, ['record' => $this->record]);
    }
}
