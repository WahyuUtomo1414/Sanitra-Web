<?php

namespace App\Filament\Resources\TransSalesQuotationHds\RelationManagers;

use App\Enums\Status\QuotationStatus;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\MsItem;
use App\Models\MsItemUnit;
use App\Models\TransSalesQuotationDt;
use App\Services\Quotation\ManageQuotationItemsService;
use App\Support\Formatting\IndonesianMoneyFormatter;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'items';

    protected static ?string $title = 'Item';

    protected static ?string $modelLabel = 'item';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('item_id')->label('Item')
                // Hanya item untuk alur kerja tipe project quotation ini; item baris yang sedang diubah tetap tampil.
                ->options(fn (?Model $record) => MsItem::query()
                    ->where(fn (Builder $query): Builder => $query
                        ->usableFor($this->getOwnerRecord()->loadMissing('projectType')->projectType?->category)
                        ->when($record?->item_id !== null, fn (Builder $query): Builder => $query->orWhereKey($record->item_id)))
                    ->orderBy('name')->pluck('name', 'id'))
                ->searchable()->preload()->required()->live()
                // Item dengan satu unit aktif langsung terpilih unitnya.
                ->afterStateUpdated(function (Get $get, Set $set): void {
                    $unitIds = MsItemUnit::query()->where('item_id', $get('item_id'))->where('active', true)->pluck('unit_id');
                    $set('unit_id', $unitIds->count() === 1 ? $unitIds->first() : null);
                }),
            Select::make('unit_id')->label('Unit')
                ->options(fn (Get $get) => MsItemUnit::query()->where('item_id', $get('item_id'))
                    ->where('active', true)->with('unit')->get()
                    ->pluck('unit.name', 'unit_id'))
                ->searchable()->preload()->required(),
            TextInput::make('qty')->label('Jumlah')->integer()->minValue(1)->required()->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotal($get, $set)),
            MoneyInput::make('unit_price')->label('Harga Satuan')
                ->minValue(0)->required()->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotal($get, $set)),
            MoneyInput::make('discount')->label('Diskon Baris')
                ->minValue(0)->nullable()->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotal($get, $set)),
            MoneyInput::display('total_price')->label('Total')->readOnly()->dehydrated(false),
            Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('item.name')
            ->columns([
                TextColumn::make('item.name')->label('Item')->searchable(),
                TextColumn::make('unit.name')->label('Unit'),
                TextColumn::make('qty')->label('Jumlah'),
                TextColumn::make('unit_price')->label('Harga Satuan')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
                TextColumn::make('discount')->label('Diskon')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
                TextColumn::make('total_price')->label('Total')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
            ])
            ->headerActions([
                CreateAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (array $data, Action $action): TransSalesQuotationDt => $this->runServiceAction($action, fn (): TransSalesQuotationDt => app(ManageQuotationItemsService::class)
                        ->save($this->getOwnerRecord(), $data)))
                    ->after(function (ItemsRelationManager $livewire): void {
                        $livewire->dispatch('quotation-totals-updated');
                        $livewire->dispatch('refresh-page');
                    }),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (TransSalesQuotationDt $record, array $data, Action $action): TransSalesQuotationDt => $this->runServiceAction($action, fn (): TransSalesQuotationDt => app(ManageQuotationItemsService::class)
                        ->save($this->getOwnerRecord(), $data, $record)))
                    ->after(function (ItemsRelationManager $livewire): void {
                        $livewire->dispatch('quotation-totals-updated');
                        $livewire->dispatch('refresh-page');
                    }),
                DeleteAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (TransSalesQuotationDt $record, Action $action): bool => $this->runServiceAction($action, fn (): bool => app(ManageQuotationItemsService::class)
                        ->delete($this->getOwnerRecord(), $record)))
                    ->after(function (ItemsRelationManager $livewire): void {
                        $livewire->dispatch('quotation-totals-updated');
                        $livewire->dispatch('refresh-page');
                    }),
            ]);
    }

    private function isDraft(): bool
    {
        return $this->getOwnerRecord()->fresh()->status?->code === QuotationStatus::Draft->value;
    }

    private static function updateTotal(Get $get, Set $set): void
    {
        $quantity = preg_replace('/\D/', '', (string) ($get('qty') ?: '0')) ?: '0';
        $unitPrice = IndonesianMoneyFormatter::parseInput($get('unit_price'));
        $discount = IndonesianMoneyFormatter::parseInput($get('discount'));
        $gross = bcmul($quantity, $unitPrice, 6);
        $total = bccomp($gross, $discount, 6) < 0 ? '0.000000' : bcsub($gross, $discount, 6);

        $set('total_price', IndonesianMoneyFormatter::formatNumber($total));
    }
}
