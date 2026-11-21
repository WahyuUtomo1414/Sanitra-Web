<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectDt;
use App\Services\Project\ManageProjectStagesService;
use App\Services\Project\OverrideLockedStageService;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;

class StagesRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahap';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')
            ->paginated(false)
            ->reorderable('sequence', fn (): bool => $this->canManageStructure)
            ->authorizeReorder(fn (): bool => Gate::allows('ManageStages:TransProjectHd'))
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai Mengatur Urutan' : 'Atur Urutan Tahap'))
            ->description(fn (): string => sprintf(
                'Total bobot %d%% · Progress %d%%',
                $this->getOwnerRecord()->stages()->sum('progress_weight'),
                $this->getOwnerRecord()->progress_percentage,
            ))->columns([
                TextColumn::make('sequence')->label('Urutan'),
                TextColumn::make('work_name')->label('Nama Tahap'),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->bulleted()->limitList(3)->expandableLimitedList()->wrap(),
                TextColumn::make('progress_weight')->label('Bobot')->suffix('%'),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStageStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStageStatus::from($state)->color()),
                TextColumn::make('start_date')->label('Tanggal Mulai')->date('d M Y'),
                TextColumn::make('end_date')->label('Tanggal Selesai')->date('d M Y'),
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
                        DatePicker::make('start_date')->label('Tanggal Mulai')->native(false),
                        DatePicker::make('end_date')->label('Tanggal Selesai')->native(false),
                    ])])
                    ->action(fn (array $data, Action $action) => $this->runAction($action, 'ManageStages:TransProjectHd',
                        fn () => app(ManageProjectStagesService::class)->execute($this->getOwnerRecord(), $data['stages']))),
            ])->recordActions([
            ViewAction::make()->label('Detail')->schema([
                TextEntry::make('work_name')->label('Nama Tahap'),
                TextEntry::make('work_detail')->label('Detail Pekerjaan')->bulleted()->placeholder('—'),
                TextEntry::make('notes')->label('Catatan')->placeholder('—'),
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
                            DatePicker::make('end_date')->label('Tanggal Selesai')->native(false),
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
            Action::make('updateStageStatus')->label('Ubah Status')
                ->authorize('UpdateStageStatus:TransProjectHd')
                ->visible(fn (TransProjectDt $record): bool => $this->isRunning() && ! $record->isLocked())
                ->schema([$this->statusField(), Textarea::make('notes')->label('Catatan')])
                ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                    fn () => app(UpdateProjectStageStatusService::class)->execute($record, ProjectStageStatus::from($data['status']), $data['notes'] ?? null))),
            Action::make('override')->label('Override')->color('warning')
                ->authorize('Override:TransProjectHd')
                ->visible(fn (TransProjectDt $record): bool => $this->isRunning() && $record->isLocked())
                ->schema([$this->statusField(), Textarea::make('reason')->label('Alasan')->required()])
                ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'Override:TransProjectHd',
                    fn () => app(OverrideLockedStageService::class)->execute($record, ProjectStageStatus::from($data['status']), $data['reason']))),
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
        return Repeater::make('work_detail')
            ->label('Detail Pekerjaan')
            ->simple(TextInput::make('point')->placeholder('Tulis poin pekerjaan')->trim()->maxLength(255)->required())
            ->defaultItems(0)
            ->addActionLabel('Tambah Poin');
    }

    private function isRunning(): bool
    {
        return $this->getOwnerRecord()->status?->code === ProjectStatus::OnProgress->value;
    }

    #[Computed]
    public function canManageStructure(): bool
    {
        return $this->isRunning() && ! $this->getOwnerRecord()->hasBilledTerm();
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

    private function statusField(): Select
    {
        return Select::make('status')->label('Status')->required()->options(collect(ProjectStageStatus::cases())
            ->mapWithKeys(fn (ProjectStageStatus $status): array => [$status->value => $status->label()])->all());
    }

    private function runAction(Action $action, string $permission, Closure $callback): void
    {
        Gate::authorize($permission);

        $this->runServiceAction($action, $callback);
        $this->redirect(TransProjectHdResource::getUrl('view', ['record' => $this->getOwnerRecord()]));
    }
}
