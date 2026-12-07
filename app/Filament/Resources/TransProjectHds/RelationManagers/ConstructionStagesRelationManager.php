<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Filament\Resources\TransSalesInvoiceHds\TransSalesInvoiceHdResource;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\TransSalesInvoiceHd;
use App\Services\Project\CheckConstructionStageService;
use App\Services\Project\OverrideLockedStageService;
use App\Services\Project\ProjectMutation;
use App\Services\Project\UncheckConstructionStageService;
use App\Traits\NotifiesServiceErrors;
use Carbon\CarbonInterface;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;

/**
 * Tab Tahap untuk project Konstruksi berplanning: tahap (No 1) dan sub-pekerjaan (No 1.1). Realisasi dicentang
 * lewat checkbox di kolom paling kanan pada baris daun; tahap induk selesai otomatis. Setiap penolakan tampil
 * sebagai alert modal (docs/task/konstruksi-bertingkat/04-pelaksanaan-progres.md). Konsultan dan project
 * Konstruksi lama tanpa planning tetap memakai StagesRelationManager.
 */
class ConstructionStagesRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahap';

    protected static ?string $modelLabel = 'tahap';

    /** Keadaan checkbox per baris. */
    private const BOX_EMPTY = 'empty';

    private const BOX_DONE = 'done';

    private const BOX_PARTIAL = 'partial';

    private const BOX_AUTO_EMPTY = 'auto-empty';

    private const BOX_LOCKED = 'locked';

    private const BOX_FROZEN = 'frozen';

    /** @var array{numbers: array<int, string>, weights: array<int, float>, children: array<int, int>, childrenDone: array<int, int>, leaves: int, leavesDone: int}|null */
    private ?array $treeCache = null;

    /** @var EloquentCollection<int, TransSalesInvoiceHd>|null */
    private ?EloquentCollection $invoiceCache = null;

    /** @var array<int, CarbonInterface>|null */
    private ?array $lastCheckLoggedAtCache = null;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof TransProjectHd
            && self::usesConstructionStages($ownerRecord)
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    /** Project Konstruksi yang punya planning. Konstruksi lama tanpa planning memakai tab tahap datar. */
    public static function usesConstructionStages(TransProjectHd $project): bool
    {
        return $project->isConstruction() && $project->planning()->exists();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sequence')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['status', 'checkedBy']))
            ->description(fn (): string => sprintf(
                'Progress %s · %d dari %d pekerjaan selesai. Centang di kolom Selesai (kanan); tahap yang punya sub-pekerjaan selesai otomatis.',
                Number::format($this->tree()['progress'], maxPrecision: 2, locale: 'id').'%',
                $this->tree()['leavesDone'],
                $this->tree()['leaves'],
            ))
            ->emptyStateHeading('Belum ada tahap pelaksanaan')
            ->emptyStateDescription('Finalisasi planning untuk membuat tahap.')
            ->emptyStateActions([
                Action::make('openPlanning')->label('Buka Planning')->icon('heroicon-o-calendar-days')
                    ->url(fn (): string => TransProjectHdResource::getUrl('planning', ['record' => $this->getOwnerRecord()])),
            ])
            ->recordClasses(fn (TransProjectDt $record): array => $record->isChecked() ? ['sanitra-stage-checked'] : [])
            ->columns([
                TextColumn::make('sequence')->label('No')->width('1%')
                    ->formatStateUsing(fn (TransProjectDt $record): string => $this->tree()['numbers'][$record->id] ?? (string) $record->sequence)
                    ->color(fn (TransProjectDt $record): ?string => $record->parent_id !== null ? 'gray' : null),
                TextColumn::make('work_name')->label('Nama')->wrap()
                    ->weight(fn (TransProjectDt $record): ?string => $record->parent_id === null ? 'semibold' : null)
                    ->extraAttributes(fn (TransProjectDt $record): array => $record->parent_id !== null ? ['style' => 'padding-inline-start: 1.5rem'] : [])
                    ->description(fn (TransProjectDt $record): ?string => filled($record->work_detail)
                        ? '• '.implode(' • ', $record->work_detail)
                        : null),
                TextColumn::make('progress_weight')->label('Bobot')->alignEnd()
                    ->formatStateUsing(fn (TransProjectDt $record): string => $this->weightLabel($record))
                    ->color(fn (TransProjectDt $record): ?string => $record->parent_id !== null || $this->childCount($record) > 0 ? 'gray' : null),
                TextColumn::make('planned_period')->label('Rencana')
                    ->state(fn (TransProjectDt $record): ?string => $this->plannedPeriod($record))->placeholder('—'),
                TextColumn::make('stage_state')->label('Status')->badge()
                    ->state(fn (TransProjectDt $record): string => $this->stateLabel($record))
                    ->color(fn (TransProjectDt $record): string => $this->stateColor($record)),
                TextColumn::make('checked_at')->label('Tgl Selesai')->date('d M Y')->placeholder('—')
                    ->description(fn (TransProjectDt $record): ?string => $record->checkedBy?->name),
                ViewColumn::make('done_box')->label('Selesai')->alignCenter()
                    ->view('filament.tables.columns.stage-checkbox')
                    ->state(fn (TransProjectDt $record): string => $this->boxState($record))
                    ->extraHeaderAttributes(['class' => 'sanitra-sticky-end'])
                    ->extraCellAttributes(['class' => 'sanitra-sticky-end'])
                    ->action($this->checkboxAction()),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat')
                    ->modalHeading(fn (TransProjectDt $record): string => ($this->tree()['numbers'][$record->id] ?? '').' · '.$record->work_name)
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('kind')->label('Jenis')
                                ->state(fn (TransProjectDt $record): string => $record->parent_id !== null
                                    ? 'Sub-pekerjaan dari '.$record->parent?->work_name
                                    : ($this->childCount($record) > 0 ? 'Tahap ('.$this->childCount($record).' sub-pekerjaan)' : 'Tahap')),
                            TextEntry::make('weight')->label('Bobot')
                                ->state(fn (TransProjectDt $record): string => $this->weightLabel($record, withNote: true)),
                            TextEntry::make('planned')->label('Rencana')
                                ->state(fn (TransProjectDt $record): ?string => $this->plannedPeriod($record))->placeholder('—'),
                            TextEntry::make('state')->label('Status')->badge()
                                ->state(fn (TransProjectDt $record): string => $this->stateLabel($record))
                                ->color(fn (TransProjectDt $record): string => $this->stateColor($record)),
                            TextEntry::make('checked_at')->label('Tanggal Selesai')->date('d M Y')->placeholder('—'),
                            TextEntry::make('checkedBy.name')->label('Dicentang Oleh')->placeholder('—'),
                            TextEntry::make('billing')->label('Tagihan')
                                ->state(fn (TransProjectDt $record): ?string => $this->billingLabel($record))->placeholder('Belum ditagih'),
                            TextEntry::make('editable')->label('Penguncian')
                                ->state(fn (TransProjectDt $record): string => $record->isLocked() ? 'Terkunci (sudah ditagih)' : 'Dapat diubah'),
                            TextEntry::make('work_detail')->label('Poin Pekerjaan')->listWithLineBreaks()->bulleted()
                                ->visible(fn (TransProjectDt $record): bool => filled($record->work_detail))->columnSpanFull(),
                            TextEntry::make('notes')->label('Catatan')->placeholder('Tidak ada catatan.')->columnSpanFull(),
                        ]),
                    ]),
                Action::make('override')->label('Override')->color('warning')->icon(Heroicon::OutlinedShieldExclamation)
                    ->authorize('Override:TransProjectHd')
                    ->visible(fn (TransProjectDt $record): bool => $this->isRunning() && $record->isLocked() && $this->childCount($record) === 0)
                    ->modalHeading(fn (TransProjectDt $record): string => 'Override · '.$record->work_name)
                    ->modalDescription('Mengubah baris yang sudah ditagih. Progres tidak dapat turun di bawah termin yang sudah lunas. Tercatat di riwayat monitoring.')
                    ->schema([
                        Select::make('status')->label('Status')->required()->live()
                            ->options([ProjectStageStatus::Draft->value => 'Belum selesai', ProjectStageStatus::Completed->value => 'Selesai']),
                        DatePicker::make('completed_date')->label('Tanggal Selesai')->native(false)->required()
                            ->default(fn (): string => today()->toDateString())
                            ->maxDate(fn (): string => today()->endOfDay()->toDateTimeString())
                            ->visible(fn (Get $get): bool => $get('status') === ProjectStageStatus::Completed->value),
                        Textarea::make('reason')->label('Alasan')->required(),
                    ])
                    ->action(fn (TransProjectDt $record, array $data, Action $action) => $this->runAction($action, 'Override:TransProjectHd',
                        fn () => app(OverrideLockedStageService::class)->execute(
                            $record,
                            ProjectStageStatus::from($data['status']),
                            $data['reason'],
                            $data['completed_date'] ?? null,
                        ))),
            ]);
    }

    /**
     * Satu aksi untuk checkbox: modal Tandai selesai, modal Batal centang, atau alert penolakan, sesuai keadaan baris.
     */
    private function checkboxAction(): Action
    {
        return Action::make('toggleDone')
            ->authorize('UpdateStageStatus:TransProjectHd')
            ->modalWidth('lg')
            ->modalIcon(fn (TransProjectDt $record): string => match ($this->boxState($record)) {
                self::BOX_EMPTY => 'heroicon-o-check-circle',
                self::BOX_DONE => 'heroicon-o-arrow-uturn-left',
                self::BOX_LOCKED => 'heroicon-o-lock-closed',
                self::BOX_FROZEN => 'heroicon-o-exclamation-triangle',
                default => 'heroicon-o-information-circle',
            })
            ->modalIconColor(fn (TransProjectDt $record): string => match ($this->boxState($record)) {
                self::BOX_EMPTY => 'success',
                self::BOX_DONE, self::BOX_LOCKED => 'warning',
                self::BOX_FROZEN => 'danger',
                default => 'info',
            })
            ->modalHeading(fn (TransProjectDt $record): string => $this->modalHeading($record))
            ->modalDescription(fn (TransProjectDt $record): string => $this->modalMessage($record))
            ->schema(fn (TransProjectDt $record): array => match ($this->boxState($record)) {
                self::BOX_EMPTY => [
                    DatePicker::make('completed_date')->label('Tanggal selesai')->native(false)->required()
                        ->default(fn (): string => today()->toDateString())
                        ->minDate(fn (): ?string => $this->getOwnerRecord()->start_date?->toDateString())
                        // Akhir hari: state cast Filament mengisi jam saat ini, sehingga batas tanggal saja menolak "hari ini".
                        ->maxDate(fn (): ?string => ProjectMutation::completedDateMax())
                        ->helperText(fn (): string => ProjectMutation::allowsFutureCompletionDate()
                            ? 'Dasar realisasi Kurva S. Mode uji: tanggal masa depan diizinkan; tidak boleh sebelum tanggal mulai project.'
                            : 'Dasar realisasi Kurva S. Tidak boleh di masa depan atau sebelum tanggal mulai project.'),
                    Textarea::make('notes')->label('Catatan')->rows(2),
                ],
                self::BOX_DONE => [Textarea::make('reason')->label('Alasan batal')->required()->rows(2)],
                default => [],
            })
            ->modalSubmitActionLabel(fn (TransProjectDt $record): string => $this->boxState($record) === self::BOX_DONE ? 'Ya, batalkan' : 'Tandai selesai')
            ->modalSubmitAction(fn (Action $action, TransProjectDt $record): Action|false => in_array($this->boxState($record), [self::BOX_EMPTY, self::BOX_DONE], true)
                ? $action->color($this->boxState($record) === self::BOX_DONE ? 'danger' : 'success')
                : false)
            ->modalCancelActionLabel(fn (TransProjectDt $record): string => in_array($this->boxState($record), [self::BOX_EMPTY, self::BOX_DONE], true) ? 'Batal' : 'Tutup')
            ->extraModalFooterActions(fn (TransProjectDt $record): array => array_values(array_filter([
                $this->boxState($record) === self::BOX_LOCKED && ($invoice = $this->lockingInvoice($record)) !== null
                    ? Action::make('openInvoice')->label('Lihat invoice')->color('gray')
                        ->url(TransSalesInvoiceHdResource::getUrl('view', ['record' => $invoice]))
                    : null,
                $this->boxState($record) === self::BOX_FROZEN && $this->getOwnerRecord()->hasOpenIssue()
                    ? Action::make('openIssues')->label('Buka tab Kendala')->color('gray')
                        ->url($this->issuesTabUrl())
                    : null,
            ])))
            ->action(function (TransProjectDt $record, array $data, Action $action): void {
                match ($this->boxState($record)) {
                    self::BOX_EMPTY => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                        fn () => app(CheckConstructionStageService::class)->execute($record, $data['completed_date'] ?? null, $data['notes'] ?? null)),
                    self::BOX_DONE => $this->runAction($action, 'UpdateStageStatus:TransProjectHd',
                        fn () => app(UncheckConstructionStageService::class)->execute($record, (string) ($data['reason'] ?? ''))),
                    default => null,
                };
            });
    }

    /**
     * Keadaan checkbox. Urutan pemeriksaan: tahap induk (otomatis), terkunci karena invoice, project tidak berjalan,
     * lalu selesai/belum.
     */
    private function boxState(TransProjectDt $record): string
    {
        $children = $this->childCount($record);
        if ($children > 0) {
            $done = $this->tree()['childrenDone'][$record->id] ?? 0;

            return match (true) {
                $done >= $children => self::BOX_DONE.'-auto',
                $done > 0 => self::BOX_PARTIAL,
                default => self::BOX_AUTO_EMPTY,
            };
        }

        if ($record->isLocked()) {
            return self::BOX_LOCKED;
        }

        if (! $this->isRunning()) {
            return self::BOX_FROZEN;
        }

        return $record->isChecked() ? self::BOX_DONE : self::BOX_EMPTY;
    }

    private function modalHeading(TransProjectDt $record): string
    {
        $number = $this->tree()['numbers'][$record->id] ?? '';

        return match ($this->boxState($record)) {
            self::BOX_EMPTY => 'Tandai selesai · '.$number.' '.$record->work_name,
            self::BOX_DONE => 'Batalkan status selesai?',
            self::BOX_LOCKED => $this->lockingInvoice($record)?->status?->code === InvoiceStatus::Paid->value
                ? 'Sudah ditagih dan lunas'
                : 'Sudah ditagih, belum dibayar',
            self::BOX_FROZEN => $this->getOwnerRecord()->status?->code === ProjectStatus::Blocked->value
                ? 'Project sedang terkendala'
                : 'Project tidak sedang berjalan',
            default => 'Tahap dihitung otomatis',
        };
    }

    private function modalMessage(TransProjectDt $record): string
    {
        $project = $this->getOwnerRecord();
        $invoice = $this->lockingInvoice($record);

        return match ($this->boxState($record)) {
            self::BOX_EMPTY => $this->checkImpact($record),
            self::BOX_DONE => $this->uncheckImpact($record),
            self::BOX_LOCKED => $invoice?->status?->code === InvoiceStatus::Paid->value
                ? sprintf('"%s" sudah masuk invoice %s yang sudah lunas, sehingga status selesainya tidak bisa dibatalkan.', $record->work_name, $invoice->code)
                : sprintf('"%s" sudah masuk invoice %s. Untuk mengubahnya, Finance harus membatalkan (void) invoice itu dulu.', $record->work_name, $invoice?->code ?? 'project ini'),
            self::BOX_FROZEN => $project->status?->code === ProjectStatus::Blocked->value
                ? 'Centang dibekukan selama ada kendala terbuka: '.$this->openIssueSummary().'. Selesaikan kendala dulu di tab Kendala.'
                : 'Centang hanya bisa dilakukan saat project berstatus Sedang Berjalan.',
            default => sprintf('"%s" selesai otomatis bila semua sub-pekerjaannya selesai (%d dari %d). Centang sub-pekerjaannya.',
                $record->work_name, $this->tree()['childrenDone'][$record->id] ?? 0, $this->childCount($record)),
        };
    }

    private function checkImpact(TransProjectDt $record): string
    {
        $weight = $this->tree()['weights'][$record->id] ?? 0.0;
        $message = sprintf('Progres project naik %s.', $this->percent($weight));

        if ($record->parent_id !== null) {
            $remaining = $this->childCount($record->parent) - ($this->tree()['childrenDone'][$record->parent_id] ?? 0);
            $message .= $remaining <= 1
                ? sprintf(' Ini sub-pekerjaan terakhir, jadi tahap "%s" ikut selesai.', $record->parent?->work_name)
                : sprintf(' Tahap "%s" masih menunggu %d sub-pekerjaan lain.', $record->parent?->work_name, $remaining - 1);
        }

        return $message;
    }

    private function uncheckImpact(TransProjectDt $record): string
    {
        $weight = $this->tree()['weights'][$record->id] ?? 0.0;
        $message = sprintf('"%s" kembali belum selesai dan progres project turun %s.', $record->work_name, $this->percent($weight));

        if ($record->parent_id !== null && $record->parent?->isChecked()) {
            $message .= sprintf(' Tahap "%s" juga kembali belum selesai.', $record->parent->work_name);
        }

        return $message.' Alasan wajib diisi.';
    }

    private function stateLabel(TransProjectDt $record): string
    {
        $children = $this->childCount($record);
        if ($children > 0) {
            $done = $this->tree()['childrenDone'][$record->id] ?? 0;

            return $done >= $children ? 'Selesai' : sprintf('%d dari %d selesai', $done, $children);
        }

        if ($record->isChecked()) {
            return 'Selesai';
        }

        return $record->end_date !== null && $record->end_date->lt(today()) ? 'Terlambat' : 'Belum';
    }

    private function stateColor(TransProjectDt $record): string
    {
        return match ($this->stateLabel($record)) {
            'Selesai' => 'success',
            'Terlambat' => 'danger',
            'Belum' => 'gray',
            default => 'info',
        };
    }

    private function weightLabel(TransProjectDt $record, bool $withNote = false): string
    {
        if ($record->parent_id !== null) {
            return $this->percent($this->tree()['weights'][$record->id] ?? 0.0).($withNote ? ' (otomatis dari bobot tahap)' : '');
        }

        $label = $record->progress_weight.'%';

        return $withNote && $this->childCount($record) > 0
            ? $label.' (dibagi ke '.$this->childCount($record).' sub-pekerjaan)'
            : $label;
    }

    private function billingLabel(TransProjectDt $record): ?string
    {
        if (! $record->isLocked()) {
            return null;
        }

        $invoice = $this->lockingInvoice($record);
        if ($invoice === null) {
            return 'Terkunci';
        }

        $status = InvoiceStatus::tryFrom((string) $invoice->status?->code);

        return $invoice->code.' · '.($status?->label() ?? '—');
    }

    /**
     * Invoice yang mengunci baris: invoice aktif (bukan void) pertama yang dibuat setelah baris dicentang.
     * Penguncian terjadi saat invoice dibuat (CreateInvoiceFromTermsService), untuk semua baris yang sudah selesai.
     * Waktu centang diambil dari log monitoring, bukan tanggal selesai, karena tanggal selesai boleh dimundurkan.
     */
    private function lockingInvoice(TransProjectDt $record): ?TransSalesInvoiceHd
    {
        if (! $record->isLocked()) {
            return null;
        }

        $invoices = $this->invoices();
        $checkedAt = $this->lastCheckLoggedAt()[$record->getKey()] ?? null;

        return $invoices->first(fn (TransSalesInvoiceHd $invoice): bool => $checkedAt === null || $invoice->created_at?->greaterThanOrEqualTo($checkedAt))
            ?? $invoices->last();
    }

    /**
     * Waktu log status terakhir per baris tahap project ini, dimuat sekali per render.
     *
     * @return array<int, CarbonInterface>
     */
    private function lastCheckLoggedAt(): array
    {
        return $this->lastCheckLoggedAtCache ??= $this->getOwnerRecord()->monitoring()
            ->whereNotNull('project_dt_id')
            ->where('log_type', ProjectMonitoringLogType::Status)
            ->selectRaw('project_dt_id, MAX(created_at) as logged_at')
            ->groupBy('project_dt_id')
            ->pluck('logged_at', 'project_dt_id')
            ->map(fn (string $loggedAt): CarbonInterface => Carbon::parse($loggedAt))
            ->all();
    }

    /** @return EloquentCollection<int, TransSalesInvoiceHd> */
    private function invoices(): EloquentCollection
    {
        return $this->invoiceCache ??= $this->getOwnerRecord()->invoices()->with('status')
            ->whereHas('status', fn (Builder $query): Builder => $query->where('code', '!=', InvoiceStatus::Void->value))
            ->orderBy('created_at')->get();
    }

    private function openIssueSummary(): string
    {
        $issues = $this->getOwnerRecord()->issues()->with('stage')
            ->whereHas('status', fn (Builder $query): Builder => $query
                ->where('type', ProjectIssueStatus::type()->value)
                ->where('code', ProjectIssueStatus::Open->value))
            ->orderBy('issue_date')->get();

        if ($issues->isEmpty()) {
            return 'tidak ada kendala terbuka';
        }

        return $issues->map(fn (TransProjectIssue $issue): string => sprintf('%s (%s, sejak %s)',
            str($issue->description)->limit(60), $issue->stage?->work_name ?? 'tanpa tahap', $issue->issue_date?->translatedFormat('d M Y')))
            ->implode('; ');
    }

    private function issuesTabUrl(): string
    {
        $key = array_search(IssuesRelationManager::class, TransProjectHdResource::getRelations(), true);

        return TransProjectHdResource::getUrl('view', ['record' => $this->getOwnerRecord(), 'relation' => $key === false ? null : (string) $key]);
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

    private function percent(float $value): string
    {
        return Number::format($value, maxPrecision: 2, locale: 'id').'%';
    }

    private function childCount(?TransProjectDt $record): int
    {
        return $record === null ? 0 : ($this->tree()['children'][$record->id] ?? 0);
    }

    private function isRunning(): bool
    {
        return $this->getOwnerRecord()->status?->code === ProjectStatus::OnProgress->value;
    }

    /**
     * Nomor tampilan, bobot efektif, jumlah sub-pekerjaan (total dan selesai), dihitung sekali per render.
     *
     * @return array{numbers: array<int, string>, weights: array<int, float>, progress: float, children: array<int, int>, childrenDone: array<int, int>, leaves: int, leavesDone: int}
     */
    private function tree(): array
    {
        return $this->treeCache ??= (function (): array {
            $stages = $this->getOwnerRecord()->stages()->with('status')->orderBy('sequence')->get(['id', 'parent_id', 'sequence', 'progress_weight', 'status_id']);
            $children = $stages->whereNotNull('parent_id')->countBy('parent_id')->all();
            $leaves = $stages->reject(fn (TransProjectDt $stage): bool => isset($children[$stage->id]));
            $weights = TransProjectDt::effectiveWeights($stages);

            return [
                'numbers' => TransProjectDt::displayNumbers($stages),
                'weights' => $weights,
                // Progress tepat (desimal) untuk tampilan; kolom progress_percentage project dibulatkan ke bawah.
                'progress' => (float) $leaves->filter(fn (TransProjectDt $stage): bool => $stage->isChecked())
                    ->sum(fn (TransProjectDt $stage): float => (float) ($weights[$stage->id] ?? 0)),
                'children' => $children,
                'childrenDone' => $stages->whereNotNull('parent_id')->filter(fn (TransProjectDt $stage): bool => $stage->isChecked())->countBy('parent_id')->all(),
                'leaves' => $leaves->count(),
                'leavesDone' => $leaves->filter(fn (TransProjectDt $stage): bool => $stage->isChecked())->count(),
            ];
        })();
    }

    private function runAction(Action $action, string $permission, Closure $callback): void
    {
        Gate::authorize($permission);

        $this->runServiceAction($action, $callback);

        $this->treeCache = null;
        $this->getOwnerRecord()->refresh();
        $this->dispatch('project-updated');
        Notification::make()->title('Tahap berhasil diperbarui.')->success()->send();
    }
}
