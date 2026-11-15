<?php

namespace App\Filament\Resources\TransBastHds\Pages;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBastHds\TransBastHdResource;
use App\Services\Bast\UpdateBastHeaderService;
use DomainException;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class EditTransBastHd extends EditRecord
{
    protected static string $resource = TransBastHdResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('update', $this->record);
        if ($this->record->status?->code === BastStatus::Signed->value) {
            Notification::make()->title('BAST yang sudah ditandatangani tidak dapat diubah.')->warning()->send();
            $this->redirect(TransBastHdResource::getUrl('view', ['record' => $this->record]));

            return;
        }

        parent::mount($record);
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(UpdateBastHeaderService::class)->execute($record, $data);
        } catch (DomainException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
            $this->halt();

            return $record;
        }
    }
}
