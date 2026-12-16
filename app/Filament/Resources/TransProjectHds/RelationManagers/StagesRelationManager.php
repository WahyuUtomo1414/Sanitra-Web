<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Forms\Components\DatePickerWithPresets;
use App\Filament\Forms\Components\PointListRepeater;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Project\CheckConstructionStageService;
use App\Services\Project\ManageProjectStagesService;
use App\Services\Project\OverrideLockedStageService;
use App\Services\Project\ProjectMutation;
use App\Services\Project\UncheckConstructionStageService;
use App\Services\Project\UpdateProjectStageStatusService;
use App\Traits\NotifiesServiceErrors;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;

class StagesRelationManager extends RelationManager
{
    /**
     * Support Service tidak memakai tahap. Konstruksi berplanning memakai ConstructionStagesRelationManager
     * (tahap bertingkat); Konsultan dan Konstruksi lama tanpa planning tetap di sini.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ! ($ownerRecord instanceof TransProjectHd && $ownerRecord->isSupportService())
            && ! ($ownerRecord instanceof TransProjectHd && ConstructionStagesRelationManager::usesConstructionStages($ownerRecord))
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    use NotifiesServiceErrors;

    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahap';

    protected static ?string $modelLabel = 'tahap';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['status', 'checkedBy']))
            ->reorderable('sequence', fn (): bool => $this->canManageStructure)
            ->authorizeReorder(fn (): bool => Gate::allows('ManageStages:TransProjectHd'))
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai Mengatur Urutan' : 'Atur Urutan Tahap'))
            ->description(fn (): string => $this->isConstruction()
                ? $this->checklistSummary()
                : sprintf(
                    'Total bobot %d%% · Progress %s%%',
                    $this->getOwnerRecord()->stages()->sum('progress_weight'),
                    Number::format($this->getOwnerRecord()->displayProgress(), maxPrecision: 2, locale: 'id'),
                ))
            ->emptyStateHeading(fn (): ?string => $this->hasPlanning() ? 'Belum ada tahap pelaksanaan' : null)
            ->emptyStateDescription(fn (): ?string => $this->hasPlanning() ? 'Finalisasi planning untuk membuat tahap.' : null)
            ->emptyStateActions([
                Action::make('openPlanning')->label('Buka Planning')->icon('heroicon-o-calendar-days')
                    ->visible(fn (): bool => $this->hasPlanning())
                    ->url(fn (): string => TransProjectHdResource::getUrl('planning', ['record' => $this->getOwnerRecord()])),
            ])
            ->recordClasses(fn (TransProjectDt $record): array => $this->isConstruction() && $record->isChecked() ? ['sanitra-stage-checked'] : [])
            ->columns([
                TextColumn::make('sequence')->label('Urutan'),
                TextColumn::make('work_name')->label('Nama Tahap'),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->bulleted()->limitList(3)->expandableLimitedList()->wrap(),
                TextColumn::make('progress_weight')->label('Bobot')->suffix('%'),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStageStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStageStatus::from($state)->color())
                    ->visible(fn (): bool => ! $this->isConstruction()),
                IconColumn::make('checked')->label('Selesai')
                    ->state(fn (TransProjectDt $record): bool => $record->isChecked())
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')->trueColor('success')
                    ->falseIcon('heroicon-o-minus-circle')->falseColor('gray')
                    ->visible(fn (): bool => $this->isConstruction()),
                TextColumn::make('checked_at')->label('Tanggal Selesai')->date('d M Y')->placeholder('—')
                    ->visible(fn (): bool => $this->isConstruction()),
                TextColumn::make('checkedBy.name')->label('Dicentang Oleh')->placeholder('—')
                    ->visible(fn (): bool => $this->isConstruction()),
                TextColumn::make('planned_period')->label('Rencana')
                    ->state(fn (TransProjectDt $record): ?string => $this->plannedPeriod($record))->placeholder('—')
                    ->visible(fn (): bool => $this->isConstruction()),
                TextColumn::make('start_date')->label('Tanggal Mulai')->date('d M Y')
                    ->visible(fn (): bool => ! $this->isConstruction()),
                TextColumn::make('end_date')->label('Rencana Selesai')->date('d M Y')
                    ->visible(fn (): bool => ! $this->isConstruction()),
                IconColumn::make('locked')->label('Terkunci')->state(fn (TransProjectDt $record): bool => $record->isLocked())
                    ->icon(fn (bool $state): ?string => $state ? 'heroicon-o-lock-closed' : null),
            ])->headerActions([
                Action::make('manageStages')->label('Sunting Struktur Tahap')->modalWidth('4xl')
                    ->authorize('ManageStages:TransProjectHd')
                    ->visible(fn (): bool => $this->canManageStructure)
                    ->fillForm(fn (): array => ['stages' => $this->getOwnerRecord()->stages()->orderBy('sequence')->get()->map(
                        fn (TransProjectDt $stage): array => [
                            ...$stage->only(['id', 'progress_weight']),
                            ...$this->stageFormData($stage),
                        ],
                    )->all()])
                    ->schema([Repeater::make('stages')->label('Tahap')->minItems(1)->columns(2)->schema([
                        Hidden::make('id'),
                        TextInput::make('work_name')->label('Nama Tahap')->maxLength(128)->required(),
                        TextInput::make('progress_weight')->label('Bobot')->integer()->minValue(1)->maxValue(100)->suffix('%')->required(),
                        $this->workDetailField()->columnSpanFull(),
                        DatePicker::make('start_date')->label('Tanggal Mulai')->native(false)
                            ->default(fn (): ?string => $this->getOwnerRecord()->start_date?->toDateString())
                            ->helperText('Bawaan: tanggal mulai project.'),
                        DatePickerWithPresets::make('end_date')->label('Rencana Selesai')
                            ->presetDays([3, 7, 10, 14])->presetMonths([1, 2, 3])->presetRelativeTo('start_date', 'Tanggal Mulai')
                            ->default(fn (): ?string => $this->getOwnerRecord()->end_date?->toDateString())
                            ->helperText('Bawaan: tanggal selesai project.'),
                    ])])
                    ->action(fn (array $data, Action $action) => $this->runAction($action, 'ManageStages:TransProjectHd',
                        fn () => app(ManageProjectStagesService::class)->execute($this->getOwnerRecord(), $data['stages']))),
            ])->recordActions([
                ViewAction::make()->label('Detail')
                    ->modalHeading(fn (TransProjectDt $record): string => 'Detail Tahap '.$record->sequence.' · '.$record->work_name)
                    ->modalWidth('2xl')
                    ->schema([
                        Grid::make(['default' => 2, 'sm' => 3])->schema([
                            TextEntry::make('progress_weight')->label('Bobot')->suffix('%'),
                            TextEntry::make('status.code')->label('Status')->badge()
                                ->formatStateUsing(fn (string $state): string => ProjectStageStatus::from($state)->label())
                                ->color(fn (string $state): string => ProjectStageStatus::from($state)->color())
                                ->visible(fn (): bool => ! $this->isConstruction()),
                            TextEntry::make('checked')->label('Selesai')->badge()
                                ->state(fn (TransProjectDt $record): string => $record->isChecked() ? 'Sudah dicentang' : 'Belum')
                                ->color(fn (TransProjectDt $record): string => $record->isChecked() ? 'success' : 'gray')
                                ->visible(fn (): bool => $this->isConstruction()),
                            TextEntry::make('editable')->label('Penguncian')->badge()
                                ->state(fn (TransProjectDt $record): string => $record->isLocked() ? 'Terkunci (sudah ditagih)' : 'Dapat diubah')
                                ->color(fn (TransProjectDt $record): string => $record->isLocked() ? 'warning' : 'gray')
                                ->icon(fn (TransProjectDt $record): ?string => $record->isLocked() ? 'heroicon-o-lock-closed' : null),
                            TextEntry::make('start_date')->label('Tanggal Mulai')->date('d M Y')->placeholder('—')
                                ->visible(fn (): bool => ! $this->isConstruction()),
                            TextEntry::make('end_date')->label('Rencana Selesai')->date('d M Y')->placeholder('—')
                                ->visible(fn (): bool => ! $this->isConstruction()),
                            TextEntry::make('planned_period')->label('Rencana')
                                ->state(fn (TransProjectDt $record): ?string => $this->plannedPeriod($record))->placeholder('—')
                                ->visible(fn (): bool => $this->isConstruction()),
                            TextEntry::make('checked_at')->label('Tanggal Selesai')->date('d M Y')->placeholder('—')
                                ->visible(fn (): bool => $this->isConstruction()),
                            TextEntry::make('checkedBy.name')->label('Dicentang Oleh')->placeholder('—')
                                ->visible(fn (): bool => $this->isConstruction()),
                        ]),
                        TextEntry::make('work_detail')->label('Detail Pekerjaan')->bulleted()->placeholder('—'),
                        TextEntry::make('notes')->label('Catatan')->placeholder('Tidak ada catatan.'),
                    ]),
                Action::make('editStage')->label('Ubah Tahap')->icon('heroicon-o-pencil-square')
                    ->authorize('ManageStages:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => $this->canManageStructure && ! $record->isLocked())
                    ->modalHeading('Ubah Tahap')
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (TransProjectDt $record): array => $this->stageFormData($record))
                    ->schema([
                        TextInput::make('work_name')->label('Nama Tahap')->maxLength(128)->required(),
                        $this->workDetailField(),
                        Grid::make(2)->schema([
                            DatePicker::make('start_date')->label('Tanggal Mulai')->native(false),
                            DatePickerWithPresets::make('end_date')->label('Rencana Selesai')
                                ->presetDays([3, 7, 10, 14])->presetMonths([1, 2, 3])->presetRelativeTo('start_date', 'Tanggal Mulai'),
                        ]),
                    ])
                    ->successNotificationTitle('Tahap berhasil diperbarui.')
                    ->action(function (TransProjectDt $record, array $data, Action $action): void {
                        Gate::authorize('ManageStages:TransProjectHd');

                        $this->runServiceAction(
                            $action,
                            fn () => app(ManageProjectStagesService::class)->updateStage($this->getOwnerRecord(), $record, $data),
                        );
                    }),
                Action::make('checkStage')->label('Centang Selesai')->icon('heroicon-o-check-circle')->color('success')
                    ->authorize('UpdateStageStatus:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => $this->isConstruction() && $this->isRunning() && ! $record->isLocked() && ! $record->isChecked())
                    ->modalHeading(fn (TransProjectDt $record): string => 'Centang Selesai · '.$record->work_name)
                    ->modalSubmitActionLabel('Centang Selesai')
                    ->schema([
                        DatePicker::make('completed_date')->label('Tanggal Selesai')->native(false)->required()
                            ->default(fn (): string => today()->toDateString())
                            // Akhir hari, bukan tanggal saja: state cast Filament mengisi jam saat ini pada nilai
                            // bawaan Y-m-d, sehingga aturan before_or_equal:{tanggal} menolak "hari ini".
                            ->maxDate(fn (): ?string => ProjectMutation::completedDateMax())
                            ->helperText(fn (): string => ProjectMutation::allowsFutureCompletionDate()
                                ? 'Tanggal pekerjaan selesai. Mode uji: tanggal masa depan diizinkan.'
                                : 'Tanggal pekerjaan selesai. Tidak boleh di masa depan.'),
                        Textarea::make('notes')->label('Catatan'),
                    ])
                    ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                        fn () => app(CheckConstructionStageService::class)->execute($record, $data['completed_date'] ?? null, $data['notes'] ?? null))),
                Action::make('uncheckStage')->label('Batal Centang')->icon('heroicon-o-x-circle')->color('gray')
                    ->authorize('UpdateStageStatus:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => $this->isConstruction() && $this->isRunning() && ! $record->isLocked() && $record->isChecked())
                    ->modalHeading(fn (TransProjectDt $record): string => 'Batal Centang · '.$record->work_name)
                    ->modalSubmitActionLabel('Batal Centang')
                    ->schema([Textarea::make('reason')->label('Alasan')->required()])
                    ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                        fn () => app(UncheckConstructionStageService::class)->execute($record, (string) ($data['reason'] ?? '')))),
                Action::make('updateStageStatus')->label('Ubah Status')
                    ->authorize('UpdateStageStatus:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => ! $this->isConstruction() && $this->isRunning() && ! $record->isLocked())
                    ->modalHeading(fn (TransProjectDt $record): string => 'Ubah Status · Tahap '.$record->sequence.' · '.$record->work_name)
                    ->fillForm(fn (TransProjectDt $record): array => ['status' => $record->status?->code])
                    ->schema([$this->statusField(), Textarea::make('notes')->label('Catatan')])
                    ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                        fn () => app(UpdateProjectStageStatusService::class)->execute($record, ProjectStageStatus::from($data['status']), $data['notes'] ?? null))),
                Action::make('override')->label('Override')->color('warning')
                    ->authorize('Override:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => $this->isRunning() && $record->isLocked())
                    ->modalHeading(fn (TransProjectDt $record): string => 'Override · Tahap '.$record->sequence.' · '.$record->work_name)
                    ->modalDescription('Tahap ini terkunci karena sudah ditagih. Progres tidak dapat turun di bawah termin yang sudah lunas. Perubahan dicatat di Log Monitoring beserta alasannya.')
                    ->fillForm(fn (TransProjectDt $record): array => ['status' => $record->status?->code])
                    ->schema(fn (): array => $this->isConstruction()
                        ? [
                            $this->statusField(checklistOnly: true)->live()
                                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                    if ($state === ProjectStageStatus::Completed->value && blank($get('completed_date'))) {
                                        $set('completed_date', today()->toDateString());
                                    }
                                }),
                            DatePicker::make('completed_date')->label('Tanggal Selesai')->native(false)->required()
                                ->default(fn (): string => today()->toDateString())
                                ->maxDate(fn (): string => today()->endOfDay()->toDateTimeString())
                                ->visible(fn (Get $get): bool => $get('status') === ProjectStageStatus::Completed->value),
                            Textarea::make('reason')->label('Alasan')->required(),
                        ]
                        : [$this->statusField(), Textarea::make('reason')->label('Alasan')->required()])
                    ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'Override:TransProjectHd',
                        fn () => app(OverrideLockedStageService::class)->execute(
                            $record,
                            ProjectStageStatus::from($data['status']),
                            $data['reason'],
                            $data['completed_date'] ?? null,
                        ))),
            ]);
    }

    /** @param array<int, int|string> $order */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        Gate::authorize('ManageStages:TransProjectHd');

        try {
            app(ManageProjectStagesService::class)->reorderStages($this->getOwnerRecord(), $order);
        } catch (DomainException $exception) {
            $this->isTableReordering = false;
            Notification::make()->danger()->title($exception->getMessage())->send();
        }
    }

    private function workDetailField(): Repeater
    {
        return PointListRepeater::make('work_detail')->label('Detail Pekerjaan');
    }

    private function isRunning(): bool
    {
        return $this->getOwnerRecord()->status?->code === ProjectStatus::OnProgress->value;
    }

    #[Computed]
    public function canManageStructure(): bool
    {
        return $this->isRunning() && ! $this->getOwnerRecord()->hasBilledTerm() && ! $this->hasPlanning();
    }

    /**
     * Paket B: project Konstruksi berplanning (Draft atau Final) tidak menyunting struktur tahap
     * di sini (KS-13, KS-15). Project Konstruksi lama tanpa planning tetap mengikuti KS-08.
     */
    private function hasPlanning(): bool
    {
        return $this->isConstruction() && $this->getOwnerRecord()->planning()->exists();
    }

    /** @return array<string, mixed> */
    private function stageFormData(TransProjectDt $stage): array
    {
        return [
            ...$stage->only(['work_name', 'work_detail']),
            'start_date' => $stage->start_date?->toDateString(),
            'end_date' => $stage->end_date?->toDateString(),
        ];
    }

    /**
     * Konstruksi hanya mengenal belum selesai dan selesai (override tahap terkunci, KS-06).
     */
    private function statusField(bool $checklistOnly = false): Select
    {
        $options = $checklistOnly
            ? [ProjectStageStatus::Draft->value => 'Belum selesai', ProjectStageStatus::Completed->value => 'Selesai']
            : collect(ProjectStageStatus::cases())
                ->mapWithKeys(fn (ProjectStageStatus $status): array => [$status->value => $status->label()])->all();

        return Select::make('status')->label('Status')->required()->options($options);
    }

    private function isConstruction(): bool
    {
        return $this->getOwnerRecord()->isConstruction();
    }

    private function checklistSummary(): string
    {
        $stages = $this->getOwnerRecord()->stages();
        $checkedCount = (clone $stages)->whereHas('status', fn (Builder $query): Builder => $query->where('code', ProjectStageStatus::Completed->value))->count();

        return sprintf(
            'Progress %s%% · %d dari %d tahap selesai',
            Number::format($this->getOwnerRecord()->displayProgress(), maxPrecision: 2, locale: 'id'),
            $checkedCount,
            $stages->count(),
        );
    }

    private function plannedPeriod(TransProjectDt $stage): ?string
    {
        $start = $stage->start_date;
        $end = $stage->end_date;

        return match (true) {
            $start !== null && $end !== null => $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y'),
            $start !== null => $start->translatedFormat('d M Y'),
            $end !== null => $end->translatedFormat('d M Y'),
            default => null,
        };
    }

    private function runAction(Action $action, string $permission, Closure $callback): void
    {
        Gate::authorize($permission);

        $this->runServiceAction($action, $callback);

        // Segarkan di tempat (bukan redirect) agar posisi layar dan tab Tahap tidak hilang.
        $this->getOwnerRecord()->refresh();
        $this->dispatch('project-updated');
        Notification::make()->title('Tahap berhasil diperbarui.')->success()->send();
    }
}
