<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Enums\BastKind;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Bast\CreateBastService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTransBast extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransBastResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $project = TransProjectHd::query()->findOrFail($data['project_id']);

        try {
            return app(CreateBastService::class)->execute($project, $data);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $this->halt();

            return new TransBast;
        }
    }

    protected function getRedirectUrl(): string
    {
        // Dengan Pemeriksaan ke halaman Ubah supaya butir bisa segera diisi; BAST Langsung sudah Lengkap.
        $fillItems = $this->record->kind === BastKind::Inspection && TransBastResource::canEdit($this->record);

        return static::getResource()::getUrl($fillItems ? 'edit' : 'view', ['record' => $this->record]);
    }
}
