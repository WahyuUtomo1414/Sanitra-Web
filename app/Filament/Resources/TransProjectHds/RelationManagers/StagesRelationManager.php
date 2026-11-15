<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Forms\Components\PointListTextarea;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectDt;
use App\Services\Project\ManageProjectStagesService;
use App\Services\Project\OverrideLockedStageService;
use App\Services\Project\UpdateProjectStageStatusService;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StagesRelationManager extends RelationManager
{
    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahap';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')->description(fn (): string => sprintf(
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
                ->visible(fn (): bool => $this->isRunning() && ! $this->getOwnerRecord()->hasBilledTerm())
                ->fillForm(fn (): array => ['stages' => $this->getOwnerRecord()->stages()->orderBy('sequence')->get()->map(
                    fn (TransProjectDt $stage): array => [
                        ...$stage->only(['id', 'work_name', 'work_detail', 'progress_weight']),
                        'start_date' => $stage->start_date?->toDateString(),
                        'end_date' => $stage->end_date?->toDateString(),
                    ],
                )->all()])
                ->schema([Repeater::make('stages')->label('Tahap')->minItems(1)->columns(2)->schema([
                    Hidden::make('id'),
                    TextInput::make('work_name')->label('Nama Tahap')->maxLength(128)->required(),
                    TextInput::make('progress_weight')->label('Bobot')->integer()->minValue(1)->maxValue(100)->suffix('%')->required(),
                    PointListTextarea::make('work_detail')->label('Detail Pekerjaan')->columnSpanFull(),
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

    private function isRunning(): bool
    {
        return $this->getOwnerRecord()->status?->code === ProjectStatus::OnProgress->value;
    }

    private function statusField(): Select
    {
        return Select::make('status')->label('Status')->required()->options(collect(ProjectStageStatus::cases())
            ->mapWithKeys(fn (ProjectStageStatus $status): array => [$status->value => $status->label()])->all());
    }

    private function runAction(Action $action, string $permission, Closure $callback): void
    {
        Gate::authorize($permission);
        try {
            $callback();
        } catch (DomainException|ValidationException $exception) {
            Notification::make()->title($this->errorMessage($exception))->danger()->send();
            $action->halt();

            return;
        }

        $this->redirect(TransProjectHdResource::getUrl('view', ['record' => $this->getOwnerRecord()]));
    }

    /** Pesan pertama dari error service, agar tampil sebagai notifikasi di modal. */
    private function errorMessage(DomainException|ValidationException $exception): string
    {
        return $exception instanceof ValidationException
            ? (string) Arr::first(Arr::flatten($exception->errors()))
            : $exception->getMessage();
    }
}
