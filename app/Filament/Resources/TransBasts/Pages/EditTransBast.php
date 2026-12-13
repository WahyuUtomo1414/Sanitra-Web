<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Filament\Resources\TransBasts\TransBastResource;
use App\Models\TransBastDt;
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

    /**
     * Isian butir dimuat sebagai array biasa (bukan repeater relationship) supaya disimpan lewat UpdateBastService
     * bersama data BAST dalam satu transaksi, lalu status dihitung ulang.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items()->get()
            ->map(fn (TransBastDt $item): array => $item->only(['id', 'sequence', 'question', 'is_required', 'allow_photo', 'notes', 'photo_path'])
                + ['answer' => $item->answer?->value])
            ->all();

        return $data;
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
