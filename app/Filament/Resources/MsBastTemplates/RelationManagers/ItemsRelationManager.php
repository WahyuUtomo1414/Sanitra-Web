<?php

namespace App\Filament\Resources\MsBastTemplates\RelationManagers;

use App\Models\MsBastItem;
use App\Models\MsBastTemplate;
use App\Models\MsBastTemplateDt;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Butir';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bast_item_id')->label('Butir BAST')->required()->searchable()
                ->options(function (?MsBastTemplateDt $record): array {
                    $alreadyUsed = $this->getOwnerRecord()->items()
                        ->when($record, fn ($query) => $query->whereKeyNot($record->id))->pluck('bast_item_id');

                    return MsBastItem::query()->where('active', true)->whereNotIn('id', $alreadyUsed)
                        ->orderBy('code')->get()->mapWithKeys(fn (MsBastItem $item): array => [
                            $item->id => $item->code.' · '.$item->question,
                        ])->all();
                })
                ->rules(['exists:ms_bast_item,id']),
            TextInput::make('sequence')->label('Urutan')->integer()->minValue(1)->required()
                ->default(fn (): int => (int) $this->getOwnerRecord()->items()->max('sequence') + 1),
            Toggle::make('is_required')->label('Wajib Diisi')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')
            ->reorderable('sequence', fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
            ->beforeReordering(fn () => Gate::authorize('update', $this->getOwnerRecord()))
            ->columns([
                TextColumn::make('sequence')->label('Urutan'),
                TextColumn::make('bastItem.code')->label('Kode Butir'),
                TextColumn::make('bastItem.question')->label('Pertanyaan / Pernyataan')->wrap(),
                IconColumn::make('is_required')->label('Wajib Diisi')->boolean(),
            ])->headerActions([
                CreateAction::make()->label('Tambah Butir')->createAnother(false)
                    ->authorize(fn () => Gate::allows('update', $this->getOwnerRecord()))
                    ->using(fn (array $data): MsBastTemplateDt => $this->saveItem($data)),
            ])->recordActions([
                EditAction::make()->authorize(fn () => Gate::allows('update', $this->getOwnerRecord()))
                    ->using(fn (MsBastTemplateDt $record, array $data): MsBastTemplateDt => $this->saveItem($data, $record)),
                DeleteAction::make()->authorize(fn () => Gate::allows('update', $this->getOwnerRecord()))
                    ->using(function (MsBastTemplateDt $record): bool {
                        Gate::authorize('update', $this->getOwnerRecord());

                        return (bool) $record->delete();
                    }),
            ]);
    }

    /** @param array<string, mixed> $data */
    private function saveItem(array $data, ?MsBastTemplateDt $record = null): MsBastTemplateDt
    {
        Gate::authorize('update', $this->getOwnerRecord());

        return DB::transaction(function () use ($data, $record): MsBastTemplateDt {
            $template = MsBastTemplate::query()->lockForUpdate()->findOrFail($this->getOwnerRecord()->id);
            $items = $template->items();
            if ($record !== null) {
                $record = $items->findOrFail($record->id);
            }

            $duplicate = $template->items()->withTrashed()->where('bast_item_id', $data['bast_item_id'])
                ->when($record, fn ($query) => $query->whereKeyNot($record->id))->first();

            if ($duplicate !== null && (! $duplicate->trashed() || $record !== null)) {
                throw ValidationException::withMessages(['bast_item_id' => 'Butir ini sudah ada di template.']);
            }
            if (! MsBastItem::query()->whereKey($data['bast_item_id'])->where('active', true)->exists()) {
                throw ValidationException::withMessages(['bast_item_id' => 'Pilih butir aktif.']);
            }
            if ($template->items()->where('sequence', $data['sequence'])
                ->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists()) {
                throw ValidationException::withMessages(['sequence' => 'Urutan sudah dipakai di template ini.']);
            }

            $item = $record ?? $duplicate ?? $template->items()->make();
            $item->fill($data);
            if ($item->trashed()) {
                $item->deleted_at = null;
                $item->deleted_by = null;
            }
            $item->save();

            return $item;
        });
    }
}
