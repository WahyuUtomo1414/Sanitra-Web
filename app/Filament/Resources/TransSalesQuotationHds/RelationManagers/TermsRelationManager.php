<?php

namespace App\Filament\Resources\TransSalesQuotationHds\RelationManagers;

use App\Enums\ProjectCategory;
use App\Enums\Status\QuotationStatus;
use App\Models\MsTermHd;
use App\Models\TransSalesTerm;
use App\Services\Quotation\ApplyTermTemplateService;
use App\Services\Quotation\ManageQuotationTermsService;
use App\Support\Formatting\IndonesianMoneyFormatter;
use App\Support\Terms\TermPercentage;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class TermsRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'terms';

    protected static ?string $title = 'Skema Termin';

    protected static ?string $modelLabel = 'skema termin';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('term_name')->label('Nama Termin')->required()->maxLength(128),
            TextInput::make('percentage')->label('Persentase')->numeric()->step(0.01)->minValue(0.01)->maxValue(100)->required()->suffix('%'),
            TextInput::make('progress_threshold')->label('Threshold Progres')
                ->integer()->minValue(0)->maxValue(100)->required()->suffix('%')
                ->default(0)
                ->hidden(fn (): bool => $this->isMonthly())
                ->helperText('Progress minimal agar termin dapat ditagih. Isi 0 bila ditagih saat project dimulai. Tidak boleh sama dengan termin lain.'),
            Toggle::make('is_retention')->label('Retensi')
                ->hidden(fn (): bool => $this->isMonthly())
                ->helperText('Penanda termin retensi (dana ditahan sampai pemeliharaan selesai). Termin retensi wajib threshold 100%.'),
            Textarea::make('notes')->label('Catatan'),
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
                TextColumn::make('status.name')->label('Status')->badge(),
            ])
            ->headerActions([
                Action::make('applyTemplate')
                    ->label('Pakai Template')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->visible(fn (): bool => $this->canApplyTemplate())
                    ->modalHeading('Pakai Template Termin')
                    ->modalDescription('Skema termin quotation ini akan diganti dengan isi template. Termin tetap bisa diubah setelahnya.')
                    ->modalSubmitActionLabel('Pakai Template')
                    ->schema([
                        Select::make('template_id')
                            ->label('Template Termin')
                            ->options(fn (): array => $this->templateOptions())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, Action $action, TermsRelationManager $livewire): void {
                        abort_unless($this->canApplyTemplate(), 403);

                        $template = MsTermHd::query()->findOrFail($data['template_id']);
                        $count = $this->runServiceAction($action, fn (): int => app(ApplyTermTemplateService::class)
                            ->execute($this->getOwnerRecord(), $template));

                        Notification::make()->title("Template {$template->name} dipakai ({$count} termin).")->success()->send();
                        $livewire->dispatch('refresh-page');
                    }),
                CreateAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (array $data, Action $action): TransSalesTerm => $this->runServiceAction($action, fn (): TransSalesTerm => app(ManageQuotationTermsService::class)
                        ->save($this->getOwnerRecord(), $data)))
                    ->after(fn (TermsRelationManager $livewire) => $livewire->dispatch('refresh-page')),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (TransSalesTerm $record, array $data, Action $action): TransSalesTerm => $this->runServiceAction($action, fn (): TransSalesTerm => app(ManageQuotationTermsService::class)
                        ->save($this->getOwnerRecord(), $data, $record)))
                    ->after(fn (TermsRelationManager $livewire) => $livewire->dispatch('refresh-page')),
                DeleteAction::make()->visible(fn (): bool => $this->isDraft())
                    ->using(fn (TransSalesTerm $record, Action $action): bool => $this->runServiceAction($action, fn (): bool => app(ManageQuotationTermsService::class)
                        ->delete($this->getOwnerRecord(), $record)))
                    ->after(fn (TermsRelationManager $livewire) => $livewire->dispatch('refresh-page')),
            ]);
    }

    private function canApplyTemplate(): bool
    {
        return $this->isDraft() && Gate::allows('update', $this->getOwnerRecord());
    }

    /** @return array<int, string> */
    private function templateOptions(): array
    {
        $category = $this->getOwnerRecord()->loadMissing('projectType')->projectType?->category;

        return MsTermHd::query()->usableFor($category)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Quotation Support Service: termin bulanan tanpa threshold progres dan tanpa retensi. */
    private function isMonthly(): bool
    {
        return $this->getOwnerRecord()->loadMissing('projectType')->projectType?->category === ProjectCategory::SupportService;
    }

    private function isDraft(): bool
    {
        return $this->getOwnerRecord()->fresh()->status?->code === QuotationStatus::Draft->value;
    }
}
