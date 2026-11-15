<?php

namespace App\Filament\Resources\TransBastHds\RelationManagers;

use App\Enums\BastAnswer;
use App\Enums\Status\BastStatus;
use App\Models\TransBastDt;
use App\Services\Bast\FillBastItemService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Butir';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')->columns([
            TextColumn::make('sequence')->label('No.'),
            TextColumn::make('question')->label('Pertanyaan / Pernyataan')->wrap(),
            IconColumn::make('is_required')->label('Wajib Diisi')->boolean(),
            TextColumn::make('answer')->label('Jawaban')->badge()
                ->formatStateUsing(fn (BastAnswer $state): string => $state->label())
                ->color(fn (BastAnswer $state): string => $state === BastAnswer::Ya ? 'success' : 'warning')
                ->placeholder('—'),
            TextColumn::make('notes')->label('Catatan')->limit(75),
            IconColumn::make('has_photo')->label('Foto')->boolean()
                ->state(fn (TransBastDt $record): bool => filled($record->photo_path)),
        ])->recordActions([
            Action::make('fill')->label('Isi')
                ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                ->visible(fn (): bool => $this->getOwnerRecord()->status?->code !== BastStatus::Signed->value)
                ->modalHeading('Isi Butir BAST')
                ->fillForm(fn (TransBastDt $record): array => [
                    'question' => $record->question,
                    'answer' => $record->answer?->value,
                    'notes' => $record->notes,
                    'photo_path' => $record->photo_path,
                ])
                ->schema(fn (TransBastDt $record): array => [
                    Textarea::make('question')->label('Pertanyaan / Pernyataan')->readOnly()->dehydrated(false),
                    Checkbox::make('clear_answer')->label('Kosongkan Jawaban')->live(),
                    Radio::make('answer')->label('Jawaban')->options(['ya' => 'Ya', 'tidak' => 'Tidak'])
                        ->visible(fn (Get $get): bool => ! $get('clear_answer')),
                    Textarea::make('notes')->label('Catatan'),
                    FileUpload::make('photo_path')->label('Foto')->image()->disk('local')->visibility('private')
                        ->directory('documents/bast/'.$this->getOwnerRecord()->getKey().'/items')
                        ->acceptedFileTypes(['image/jpeg', 'image/png'])->maxSize(5120)
                        ->preventFilePathTampering()->visible($record->allow_photo),
                ])->action(function (TransBastDt $record, array $data, Action $action): void {
                    Gate::authorize('update', $this->getOwnerRecord());

                    if ($data['clear_answer'] ?? false) {
                        $data['answer'] = null;
                    }
                    try {
                        app(FillBastItemService::class)->execute($record, $data);
                    } catch (DomainException $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                        $action->halt();

                        return;
                    }

                    $this->dispatch('refresh-page');
                }),
        ]);
    }
}
