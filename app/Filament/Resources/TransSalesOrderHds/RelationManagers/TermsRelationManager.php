<?php

namespace App\Filament\Resources\TransSalesOrderHds\RelationManagers;

use App\Enums\ProjectCategory;
use App\Enums\Status\TermStatus;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Models\TransSalesTerm;
use App\Support\Formatting\IndonesianMoneyFormatter;
use App\Support\Terms\TermPercentage;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    protected static ?string $modelLabel = 'termin';

    protected static ?string $title = 'Skema Termin';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('notes')->label('Catatan')->nullable()->rows(4),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Termin')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('term_name')->label('Termin'),
                        TextEntry::make('sequence')->label('Urutan'),
                        TextEntry::make('percentage')->label('Persentase')->suffix('%'),
                        TextEntry::make('progress_threshold')->label('Threshold Progress')->suffix('%')
                            ->hidden(fn (): bool => $this->isMonthly()),
                        TextEntry::make('is_retention')->label('Retensi')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak')
                            ->hidden(fn (): bool => $this->isMonthly()),
                        TextEntry::make('amount')->label('Nilai')
                            ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
                        TextEntry::make('status.name')->label('Status')->badge()
                            ->color(fn (TransSalesTerm $record): string => TermStatus::tryFrom($record->status?->code ?? '')?->color() ?? 'gray'),
                        TextEntry::make('notes')->label('Catatan')->columnSpanFull()
                            ->placeholder('—'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('term_name')
            // Support Service minimal 12 termin bulanan: satu tahun tampil dalam satu halaman.
            ->paginated([12, 24, 'all'])
            ->defaultPaginationPageOption(12)
            ->columns([
                TextColumn::make('sequence')->label('Urutan')->sortable(),
                TextColumn::make('term_name')->label('Termin')->searchable(),
                TextColumn::make('percentage')->label('Persentase')->formatStateUsing(fn ($state): string => TermPercentage::format($state)),
                TextColumn::make('progress_threshold')->label('Threshold')->suffix('%')
                    ->hidden(fn (): bool => $this->isMonthly()),
                IconColumn::make('is_retention')->label('Retensi')->boolean()
                    ->trueIcon('heroicon-o-check-circle')->trueColor('warning')
                    ->falseIcon('heroicon-o-minus')->falseColor('gray')
                    ->visibleFrom('md')
                    ->hidden(fn (): bool => $this->isMonthly()),
                TextColumn::make('amount')->label('Nilai')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
                TextColumn::make('status.name')->label('Status')->badge()
                    ->color(fn (TransSalesTerm $record): string => TermStatus::tryFrom($record->status?->code ?? '')?->color() ?? 'gray'),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()->label('Ubah Catatan')
                    ->visible(fn (): bool => TransSalesOrderHdResource::canEdit($this->getOwnerRecord()))
                    ->using(function (TransSalesTerm $record, array $data): TransSalesTerm {
                        if ($record->order_hd_id !== $this->getOwnerRecord()->id) {
                            abort(403);
                        }

                        abort_unless(TransSalesOrderHdResource::canEdit($this->getOwnerRecord()), 403);

                        $record->update(['notes' => $data['notes'] ?? null]);

                        return $record;
                    }),
            ]);
    }

    /** Sales Order Support Service: termin bulanan tanpa threshold progres dan tanpa retensi. */
    private function isMonthly(): bool
    {
        return $this->getOwnerRecord()->loadMissing('projectType')->projectType?->category === ProjectCategory::SupportService;
    }
}
