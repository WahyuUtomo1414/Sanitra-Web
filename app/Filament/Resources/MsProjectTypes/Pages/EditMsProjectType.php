<?php

namespace App\Filament\Resources\MsProjectTypes\Pages;

use App\Filament\Actions\ReferencedMasterAction;
use App\Filament\Resources\MsProjectTypes\MsProjectTypeResource;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMsProjectType extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsProjectTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ReferencedMasterAction::guard(DeleteAction::make()),
            ReferencedMasterAction::guard(ForceDeleteAction::make()),
            RestoreAction::make(),
        ];
    }

    /**
     * Hook updating MsProjectType menolak perubahan alur kerja pada tipe yang sudah
     * dipakai; tampilkan sebagai notifikasi, bukan halaman error.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (DomainException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();

            return $record;
        }
    }
}
