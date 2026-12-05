<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectStatus;
use App\Exports\ProjectPlanningExport;
use App\Filament\Forms\Components\DatePickerWithPresets;
use App\Filament\Forms\Components\PointListRepeater;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\Project\BuildStageGanttService;
use App\Services\Project\CopyProjectPlanningService;
use App\Services\Project\CreatePlanningRevisionService;
use App\Services\Project\FinalizeProjectPlanningService;
use App\Services\Project\ImportProjectPlanningService;
use App\Services\Project\SaveProjectPlanningService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Halaman Planning project Konstruksi (paket B). Project selain Konstruksi → 403;
 * project Konstruksi tanpa planning (dibuat sebelum paket B) → 404.
 *
 * Tahap planning tampil dalam satu card dengan dua tampilan (paket 08): Gantt (bawaan; seret bar, menu ⋯ per baris)
 * dan Tabel (urutan dan detail). Tambah/ubah/hapus memakai modal yang sama di kedua tampilan. Setiap aksi langsung
 * tersimpan (planning Draft), sehingga tidak ada tombol Simpan Draft.
 */
class ManageProjectPlanning extends Page implements HasTable
{
    use InteractsWithRecord, InteractsWithTable, NotifiesServiceErrors;

    protected static string $resource = TransProjectHdResource::class;

    private ?TransProjectPlanningHd $planningCache = null;

    /**
     * Hasil validasi import Excel yang menunggu konfirmasi di modal pratinjau.
     *
     * @var array{rows: list<array<string, mixed>>, errors: list<string>, totalWeight: int}|array{}
     */
    public array $pendingImport = [];

    /** Tampilan card tahap: `gantt` atau `table`; diingat per sesi login. */
    #[Session]
    public string $planningView = 'gantt';

    /** @var array{numbers: array<int, string>, weights: array<int, float>, children: array<int, int>, stages: int, subStages: int}|null */
    private ?array $treeCache = null;

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof TransProjectHd
            && $record->isConstruction()
            && TransProjectHdResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(static::canAccess(['record' => $this->getRecord()]), 403);
        abort_if($this->planning() === null, 404);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Planning — '.$this->project()->code.' '.$this->project()->project_name;
    }

    public function getBreadcrumb(): string
    {
        return 'Planning';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan')->columnSpanFull()->schema([
                Grid::make(['default' => 1, 'md' => 4])->schema([
                    TextEntry::make('planning_status')->label('Status planning')->badge()
                        ->state(fn (): string => ($this->isFinal() ? PlanningStatus::Final->label() : PlanningStatus::Draft->label()).' · versi '.$this->planning()->version)
                        ->color(fn (): string => $this->isFinal() ? PlanningStatus::Final->color() : PlanningStatus::Draft->color()),
                    TextEntry::make('planning_weight')->label('Total bobot')->badge()
                        ->state(fn (): string => $this->planning()->totalWeight().' / 100')
                        ->color(fn (): string => $this->planning()->totalWeight() === 100 ? 'success' : 'danger'),
                    TextEntry::make('project_period')->label('Periode project')
                        ->state(fn (): string => $this->project()->start_date->translatedFormat('d M Y').' – '.$this->project()->end_date->translatedFormat('d M Y')),
                    TextEntry::make('planning_finalized')->label('Difinalisasi')
                        ->state(fn (): string => $this->isFinal()
                            ? ($this->planning()->finalizedBy?->name ?? '—').' · '.$this->planning()->finalized_at?->translatedFormat('d M Y H:i')
                            : '—'),
                    TextEntry::make('revision_reason')->label('Alasan revisi')->columnSpanFull()
                        ->visible(fn (): bool => $this->planning()->version > 1)
                        ->state(fn (): ?string => $this->planning()->revision_reason),
                    TextEntry::make('planning_notes')->label('Catatan planning')->columnSpanFull()
                        ->state(fn (): ?string => $this->planning()->notes)
                        ->placeholder('—'),
                ]),
            ]),
            Callout::make('Siap difinalisasi')->success()->columnSpanFull()
                ->visible(fn (): bool => ! $this->isFinal() && $this->missingRequirements() === []),
            Callout::make('Belum bisa difinalisasi')->danger()->columnSpanFull()
                ->description(fn (): Htmlable => new HtmlString(collect($this->missingRequirements())
                    ->map(fn (string $message): string => e($message))->implode('<br>')))
                ->visible(fn (): bool => ! $this->isFinal() && $this->missingRequirements() !== []),
            Section::make('Tahap & jadwal')->columnSpanFull()
                ->description(fn (): ?string => match (true) {
                    ! $this->canManage() => 'Rencana planning. Planning final hanya bisa diubah lewat Buat Revisi.',
                    $this->planningView === 'table' => 'Seret ikon urutan untuk mengubah urutan tahap (sub-pekerjaan ikut tahapnya). Bobot tahap dibagi rata ke sub-pekerjaannya.',
                    default => 'Seret bar untuk menggeser, tarik ujungnya untuk mengubah mulai atau selesai. Baris belum dijadwalkan: klik lalu seret di barisnya. Klik nama tahap untuk menyorot barisnya.',
                })
                ->afterHeader([
                    Action::make('showGantt')->label('Gantt')->icon(Heroicon::OutlinedChartBar)
                        ->color(fn (): string => $this->planningView === 'gantt' ? 'primary' : 'gray')
                        ->outlined(fn (): bool => $this->planningView !== 'gantt')
                        ->action(fn () => $this->planningView = 'gantt'),
                    Action::make('showTable')->label('Tabel')->icon(Heroicon::OutlinedTableCells)
                        ->color(fn (): string => $this->planningView === 'table' ? 'primary' : 'gray')
                        ->outlined(fn (): bool => $this->planningView !== 'table')
                        ->action(fn () => $this->planningView = 'table'),
                    $this->addStageAction(),
                ])
                ->schema([
                    View::make('filament.resources.trans-project-hds.gantt')
                        ->visible(fn (): bool => $this->planningView !== 'table')
                        ->viewData(fn (): array => [
                            'gantt' => app(BuildStageGanttService::class)->forPlanning($this->planning()),
                            'showDates' => true,
                            'editableDates' => $this->canManage(),
                            'deletableIds' => $this->deletableStageIds(),
                            'withActionModals' => true,
                        ]),
                    EmbeddedTable::make()->visible(fn (): bool => $this->planningView === 'table'),
                ]),
        ]);
    }

    /**
     * Ubah tanggal satu baris daun dari kolom tanggal grid (null = tidak diubah).
     */
    public function updateStageDates(int $stageId, ?string $startDate, ?string $endDate): void
    {
        $stage = $this->editableStage($stageId);
        if ($stage === null) {
            return;
        }

        $this->saveStageDates($stage, $startDate ?? $stage->start_date?->toDateString(), $endDate ?? $stage->end_date?->toDateString());
    }

    /**
     * Hasil seret bar Gantt: `move` menggeser mulai dan selesai, `start` hanya mengubah mulai, `end` hanya mengubah
     * selesai. Satuan hari; durasi minimal satu hari.
     */
    public function moveStage(int $stageId, int $days, string $mode): void
    {
        $stage = $this->editableStage($stageId);
        if ($stage === null || $stage->start_date === null || $stage->end_date === null) {
            return;
        }

        $start = in_array($mode, ['move', 'start'], true) ? $stage->start_date->copy()->addDays($days) : $stage->start_date->copy();
        $end = in_array($mode, ['move', 'end'], true) ? $stage->end_date->copy()->addDays($days) : $stage->end_date->copy();

        $this->saveStageDates($stage, $start->min($end)->toDateString(), $end->max($start)->toDateString());
    }

    /**
     * Baris planning yang boleh diubah dari Gantt. Null (dengan pesan) bila baris sudah tidak ada atau planning sudah
     * tidak bisa diubah, mis. dihapus atau difinalisasi di tab lain; tampilan lalu dirender ulang dari data terbaru.
     */
    /**
     * Pindah urutan sub-pekerjaan lewat seret di Gantt: di atas atau di bawah saudaranya (satu tahap induk).
     * Urutan disimpan lewat service yang sama dengan seret di tabel.
     */
    public function reorderSubStage(int $stageId, int $targetId, string $placement): void
    {
        $stage = $this->editableStage($stageId);
        if ($stage === null) {
            return;
        }

        Gate::authorize('ManagePlanning:TransProjectHd');

        $target = $stage->parent_id !== null && $targetId !== $stageId ? $this->planning()->stages()->find($targetId) : null;
        if ($target === null || $target->parent_id !== $stage->parent_id || ! in_array($placement, ['before', 'after'], true)) {
            Notification::make()->title('Sub-pekerjaan hanya bisa dipindah di dalam tahapnya.')->warning()->send();
            $this->resetPlanning();

            return;
        }

        $order = $this->planning()->stages()->orderBy('sequence')->pluck('id')->reject(fn (int $id): bool => $id === $stage->id)->values();
        $order->splice($order->search($target->id) + ($placement === 'after' ? 1 : 0), 0, [$stage->id]);

        try {
            app(SaveProjectPlanningService::class)->reorderStages($this->planning(), $order->all());
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
        }

        $this->resetPlanning();
    }

    private function editableStage(int $stageId): ?TransProjectPlanningDt
    {
        $stage = $this->canManage() ? $this->planning()->stages()->find($stageId) : null;

        if ($stage === null) {
            Notification::make()->title('Planning sudah berubah di tempat lain. Tampilan diperbarui.')->warning()->send();
            $this->resetPlanning();
        }

        return $stage;
    }

    private function saveStageDates(TransProjectPlanningDt $stage, ?string $startDate, ?string $endDate): void
    {
        Gate::authorize('ManagePlanning:TransProjectHd');

        try {
            app(SaveProjectPlanningService::class)->saveStage($this->planning(), [
                'work_name' => $stage->work_name,
                'progress_weight' => $stage->progress_weight,
                'work_detail' => $stage->work_detail,
                'notes' => $stage->notes,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ], $stage);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
        }

        $this->resetPlanning();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => TransProjectPlanningDt::query()->where('planning_hd_id', $this->planning()->getKey())
                ->with('revisedFrom.executionStage.status'))
            ->defaultSort('sequence')
            ->paginated(false)
            ->modelLabel('tahap')
            ->pluralModelLabel('tahap')
            ->reorderable('sequence', fn (): bool => $this->canManage())
            ->columns([
                TextColumn::make('sequence')->label('No')->width('1%')
                    ->formatStateUsing(fn (TransProjectPlanningDt $record): string => $this->tree()['numbers'][$record->id] ?? (string) $record->sequence)
                    ->color(fn (TransProjectPlanningDt $record): ?string => $record->parent_id !== null ? 'gray' : null),
                TextColumn::make('work_name')->label('Nama Tahap')->wrap()
                    ->weight(fn (TransProjectPlanningDt $record): ?string => $record->parent_id === null ? 'semibold' : null)
                    ->extraAttributes(fn (TransProjectPlanningDt $record): array => $record->parent_id !== null ? ['style' => 'padding-inline-start: 1.5rem'] : [])
                    ->description(fn (TransProjectPlanningDt $record): ?string => $this->executionDoneLabel($record) ?? $record->notes)
                    ->summarize(Summarizer::make()->label('Jumlah')
                        ->using(fn (): string => sprintf('%d tahap, %d sub-pekerjaan', $this->tree()['stages'], $this->tree()['subStages']))),
                TextColumn::make('progress_weight')->label('Bobot')->alignEnd()->width('1%')
                    ->formatStateUsing(fn (TransProjectPlanningDt $record): string => $record->parent_id !== null
                        ? Number::format($this->tree()['weights'][$record->id] ?? 0, maxPrecision: 2, locale: 'id').'%'
                        : $record->progress_weight.'%')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $record->parent_id !== null || $this->childCount($record) > 0 ? 'gray' : null)
                    ->summarize(Sum::make()->label('Total')->suffix('%')),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y')->width('1%')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('Belum diisi')
                    ->summarize(Summarizer::make()->label('Paling awal')->using(fn (): string => $this->scheduleSpan()['start'])),
                TextColumn::make('end_date')->label('Selesai')->date('d M Y')->width('1%')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('Belum diisi')
                    ->summarize(Summarizer::make()->label('Paling akhir')->using(fn (): string => $this->scheduleSpan()['end'])),
                TextColumn::make('duration')->label('Durasi')->width('1%')
                    // Di layar laptop (<1536px) tabel melebar dan tombol aksi terpotong; durasi tetap tampil di bar Gantt.
                    ->visibleFrom('2xl')
                    ->state(fn (TransProjectPlanningDt $record): ?string => $record->durationDays() > 0 ? $record->durationDays().' hari' : null)
                    ->placeholder('—')
                    // Rentang jadwal (mulai paling awal s.d. selesai paling akhir), bukan jumlah durasi:
                    // tahap yang tumpang tindih akan terhitung berkali-kali bila dijumlahkan.
                    ->summarize(Summarizer::make()->label('Rentang')->using(fn (): string => $this->scheduleSpan()['days'])),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->wrap()
                    ->state(fn (TransProjectPlanningDt $record): array => $this->childCount($record) > 0
                        ? [sprintf('%d sub-pekerjaan', $this->childCount($record))]
                        : ($record->work_detail ?? []))
                    ->bulleted(fn (TransProjectPlanningDt $record): bool => $this->childCount($record) === 0)
                    ->listWithLineBreaks()->limitList(3)->expandableLimitedList()
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('—'),
            ])
            ->recordActions([
                $this->configureAddSubStageAction(Action::make('addSubStage')),
                $this->configureEditStageAction(EditAction::make()),
                $this->configureDeleteStageAction(DeleteAction::make()),
            ])
            ->emptyStateHeading('Belum ada tahap')
            ->emptyStateDescription('Tambahkan tahap planning, lalu lengkapi bobot dan tanggalnya.');
    }

    public function addStageAction(): Action
    {
        return Action::make('addStage')->label('Tahap')->icon(Heroicon::OutlinedPlus)
            ->visible(fn (): bool => $this->canManage())
            ->modalHeading('Tambah tahap')
            ->schema(fn (): array => $this->stageFormComponents(null))
            ->modalSubmitActionLabel('Simpan')
            ->action(function (array $data, Action $action): void {
                Gate::authorize('ManagePlanning:TransProjectHd');
                $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                    ->saveStage($this->planning(), $data));
                Notification::make()->title('Tahap ditambahkan.')->success()->send();
                $this->resetPlanning();
            });
    }

    /** Menu ⋯ di Gantt: `$wire.mountAction('ganttAddSubStage', { stage: id })`. */
    public function ganttAddSubStageAction(): Action
    {
        return $this->forGanttStage($this->configureAddSubStageAction(Action::make('ganttAddSubStage')));
    }

    public function ganttEditStageAction(): Action
    {
        return $this->forGanttStage($this->configureEditStageAction(EditAction::make('ganttEditStage')));
    }

    public function ganttDeleteStageAction(): Action
    {
        return $this->forGanttStage($this->configureDeleteStageAction(DeleteAction::make('ganttDeleteStage')));
    }

    /**
     * Record aksi menu ⋯ diambil dari argumen `stage`. Tahap yang tidak ada di planning ini (mis. sudah dihapus di tab
     * lain) memakai model kosong lalu aksinya disembunyikan: tanpa itu Filament jatuh ke record halaman (project)
     * dan closure bertipe TransProjectPlanningDt gagal (500).
     *
     * @template TAction of Action
     *
     * @param  TAction  $action
     * @return TAction
     */
    private function forGanttStage(Action $action): Action
    {
        return $action
            ->record(fn (array $arguments): TransProjectPlanningDt => $this->findStage($arguments['stage'] ?? null) ?? new TransProjectPlanningDt)
            ->hidden(fn (TransProjectPlanningDt $record): bool => ! $record->exists);
    }

    private function configureAddSubStageAction(Action $action): Action
    {
        return $action->label('Sub')->tooltip('Tambah sub-pekerjaan')
            ->icon(Heroicon::OutlinedPlus)->color('gray')
            ->visible(fn (?TransProjectPlanningDt $record): bool => $this->canManage() && $record?->parent_id === null)
            ->modalHeading(fn (?TransProjectPlanningDt $record): string => 'Tambah sub-pekerjaan: '.($this->tree()['numbers'][$record?->id] ?? '').' '.$record?->work_name)
            ->modalDescription('Bobot tahap dibagi rata ke sub-pekerjaannya; tanggal tahap mengikuti sub-pekerjaannya.')
            ->schema(fn (?TransProjectPlanningDt $record): array => $this->stageFormComponents(null, $record))
            ->modalSubmitActionLabel('Simpan')
            ->action(function (TransProjectPlanningDt $record, array $data, Action $action): void {
                Gate::authorize('ManagePlanning:TransProjectHd');
                $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                    ->saveStage($this->planning(), [...$data, 'parent_id' => $record->id]));
                Notification::make()->title('Sub-pekerjaan ditambahkan.')->success()->send();
                $this->resetPlanning();
            });
    }

    private function configureEditStageAction(EditAction $action): EditAction
    {
        return $action
            ->visible(fn (): bool => $this->canManage())
            ->schema(fn (?TransProjectPlanningDt $record): array => $this->stageFormComponents($record))
            ->modalHeading(fn (?TransProjectPlanningDt $record): string => ($record?->parent_id !== null ? 'Ubah Sub-pekerjaan ' : 'Ubah Tahap ').($this->tree()['numbers'][$record?->id] ?? $record?->sequence).' · '.$record?->work_name)
            ->using(function (TransProjectPlanningDt $record, array $data, Action $action): TransProjectPlanningDt {
                Gate::authorize('ManagePlanning:TransProjectHd');

                return $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                    ->saveStage($this->planning(), $data, $record));
            })
            ->after(fn () => $this->resetPlanning());
    }

    private function configureDeleteStageAction(DeleteAction $action): DeleteAction
    {
        return $action
            // Revisi: baris yang sudah selesai atau ditagih di pelaksanaan tidak bisa dihapus (06 §6.2).
            ->visible(fn (?TransProjectPlanningDt $record): bool => $this->canManage() && $record !== null && $this->executionDoneLabel($record) === null)
            ->modalHeading(fn (?TransProjectPlanningDt $record): string => 'Hapus '.($record?->parent_id !== null ? 'sub-pekerjaan ' : 'tahap ').$record?->work_name.'?')
            ->modalDescription(fn (?TransProjectPlanningDt $record): string => $record !== null && $this->childCount($record) > 0
                ? sprintf('Tahap ini punya %d sub-pekerjaan yang ikut terhapus.', $this->childCount($record))
                : 'Baris ini dihapus dari planning.')
            ->using(function (TransProjectPlanningDt $record, Action $action): bool {
                Gate::authorize('ManagePlanning:TransProjectHd');
                try {
                    app(SaveProjectPlanningService::class)->deleteStage($this->planning(), $record);
                } catch (DomainException|ValidationException $exception) {
                    // Konfirmasi hapus tidak punya isian, jadi modal ditutup (bukan ditahan) setelah pesan tampil.
                    $this->notifyServiceError($exception);
                    $action->cancel();
                }

                return true;
            })
            // Halaman resource ber-record mengarahkan DeleteAction ke index Project; tetap di halaman Planning.
            ->successRedirectUrl(fn (): string => TransProjectHdResource::getUrl('planning', ['record' => $this->project()]))
            ->after(fn () => $this->resetPlanning());
    }

    private function findStage(int|string|null $stageId): ?TransProjectPlanningDt
    {
        return $stageId === null ? null : $this->planning()->stages()->find($stageId);
    }

    /**
     * Baris yang boleh dihapus dari menu ⋯ Gantt (bukan baris revisi yang sudah selesai/ditagih di pelaksanaan).
     *
     * @return list<int>
     */
    private function deletableStageIds(): array
    {
        return $this->planning()->stages()->with('revisedFrom.executionStage.status')->get()
            ->filter(fn (TransProjectPlanningDt $stage): bool => $this->executionDoneLabel($stage) === null)
            ->pluck('id')->values()->all();
    }

    /**
     * Urutan disimpan lewat service (bukan update massal bawaan tabel) supaya unique (planning_hd_id, sequence)
     * tidak bentrok dan planning Final tetap terkunci.
     *
     * @param  array<int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if (! $this->canManage()) {
            return;
        }

        Gate::authorize('ManagePlanning:TransProjectHd');

        try {
            app(SaveProjectPlanningService::class)->reorderStages($this->planning(), $order);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
        }

        $this->resetPlanning();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToProject')->label('Kembali ke Project')->color('gray')
                ->url(fn (): string => TransProjectHdResource::getUrl('view', ['record' => $this->project()])),
            Action::make('editNotes')->label('Ubah Catatan')->icon('heroicon-o-pencil-square')->color('gray')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => $this->canManage())
                ->modalHeading('Catatan planning')
                ->fillForm(fn (): array => ['notes' => $this->planning()->notes])
                ->schema([Textarea::make('notes')->label('Catatan planning')->rows(4)])
                ->action(function (array $data, Action $action): void {
                    $this->runServiceAction($action, fn () => app(SaveProjectPlanningService::class)->saveNotes($this->planning(), $data['notes'] ?? null));
                    $this->resetPlanning();
                })
                ->successNotificationTitle('Catatan planning disimpan.'),
            ActionGroup::make([
                Action::make('downloadExcel')->label('Unduh Excel')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => Excel::download(
                        new ProjectPlanningExport($this->planning()),
                        sprintf('planning-%s-v%d.xlsx', Str::slug($this->project()->code), $this->planning()->version),
                    )),
                Action::make('importExcel')->label('Import Excel')->icon('heroicon-o-arrow-up-tray')
                    ->authorize('ManagePlanning:TransProjectHd')
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading('Import planning dari Excel')
                    ->modalDescription('Pakai format dari Unduh Excel: No (1 = tahap, 1.1 = sub-pekerjaan), Nama, Bobot (hanya tahap), Mulai, Selesai (YYYY-MM-DD), Poin (dipisah |), Catatan. File divalidasi dan ditampilkan dulu sebelum disimpan.')
                    ->schema([
                        FileUpload::make('file')->label('File .xlsx')->required()->disk('local')->directory('tmp/planning-import')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->maxSize(5120)
                            ->validationMessages([
                                'mimetypes' => 'File harus berformat Excel .xlsx. Pakai file dari tombol Unduh Excel (bukan .xls atau .csv).',
                                'max' => 'Ukuran file maksimal 5 MB.',
                            ]),
                    ])
                    ->modalSubmitActionLabel('Periksa file')
                    ->action(function (array $data): void {
                        $path = (string) $data['file'];
                        $this->pendingImport = app(ImportProjectPlanningService::class)->parse(Storage::disk('local')->path($path), $this->planning());
                        Storage::disk('local')->delete($path);
                        $this->replaceMountedAction('confirmImport');
                    }),
                Action::make('copyPlanning')->label('Salin dari Project Lain')->icon('heroicon-o-document-duplicate')
                    ->authorize('ManagePlanning:TransProjectHd')
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading('Salin planning dari project lain')
                    ->modalDescription('Tahap, sub-pekerjaan, bobot, poin, dan catatan disalin. Tanggal digeser sejauh selisih tanggal mulai kedua project lalu dipotong ke periode project ini. Isi planning Draft sekarang diganti.')
                    ->schema([
                        Select::make('source_project_id')->label('Project sumber')->required()->searchable()
                            ->options(fn (): array => TransProjectHd::query()
                                ->whereKeyNot($this->project()->getKey())
                                ->where('project_type_id', $this->project()->project_type_id)
                                ->whereHas('planning')
                                ->latest('id')->limit(100)->get(['id', 'code', 'project_name'])
                                ->mapWithKeys(fn (TransProjectHd $project): array => [$project->id => $project->code.' · '.$project->project_name])
                                ->all()),
                    ])
                    ->modalSubmitActionLabel('Salin dan ganti')
                    ->action(function (array $data, Action $action): void {
                        Gate::authorize('ManagePlanning:TransProjectHd');
                        $count = $this->runServiceAction($action, fn (): int => app(CopyProjectPlanningService::class)
                            ->execute($this->planning(), TransProjectHd::query()->findOrFail($data['source_project_id'])));
                        $this->resetPlanning();
                        Notification::make()->title($count.' baris planning disalin.')->success()->send();
                    }),
            ])->label('Excel & Salin')->icon('heroicon-o-table-cells')->color('gray')->button(),
            Action::make('createRevision')->label('Buat Revisi')->icon('heroicon-o-document-duplicate')->color('gray')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => $this->isFinal() && $this->project()->status?->code === ProjectStatus::OnProgress->value)
                ->modalHeading(fn (): string => 'Buat revisi planning versi '.($this->planning()->version + 1))
                ->modalDescription('Planning final saat ini disalin menjadi Draft versi baru. Tahap pelaksanaan baru disesuaikan saat revisi difinalisasi; sub-pekerjaan yang sudah selesai atau ditagih tidak boleh dihapus. Versi lama tetap tersimpan sebagai pembanding Kurva S.')
                ->schema([Textarea::make('reason')->label('Alasan revisi')->required()->rows(3)])
                ->modalSubmitActionLabel('Buat revisi')
                ->action(function (array $data, Action $action): void {
                    $this->runServiceAction($action, fn () => app(CreatePlanningRevisionService::class)->execute($this->planning(), (string) $data['reason']));
                    $this->resetPlanning();
                    Notification::make()->title('Revisi planning dibuat. Ubah lalu finalisasi.')->success()->send();
                }),
            Action::make('finalizePlanning')->label('Finalisasi')->color('success')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => $this->canManage() && $this->missingRequirements() === [])
                ->requiresConfirmation()
                ->modalHeading('Finalisasi planning')
                ->modalDescription(fn (): string => $this->planning()->version > 1
                    ? 'Revisi akan dikunci dan tahap pelaksanaan disesuaikan: baris baru ditambah, baris yang dihapus ikut dihapus, nama/bobot/tanggal diperbarui. Status selesai dan kunci invoice tetap.'
                    : sprintf(
                        'Planning akan dikunci sebagai baseline dan %s. Setelah final, perubahan jadwal dilakukan lewat Buat Revisi.',
                        $this->tree()['subStages'] > 0
                            ? sprintf('%d tahap dengan %d sub-pekerjaan dibuat di pelaksanaan', $this->tree()['stages'], $this->tree()['subStages'])
                            : sprintf('%d tahap pelaksanaan dibuat', $this->tree()['stages']),
                    ))
                ->action(fn (Action $action) => $this->finalize($action)),
        ];
    }

    /**
     * Modal pratinjau import (dibuka dari aksi Import Excel lewat replaceMountedAction). Tombol Simpan hanya
     * muncul bila semua baris valid.
     */
    public function confirmImportAction(): Action
    {
        return Action::make('confirmImport')
            ->modalHeading('Pratinjau import planning')
            ->modalWidth('5xl')
            ->schema([
                View::make('filament.resources.trans-project-hds.planning-import-preview')
                    ->viewData(fn (): array => ['import' => $this->pendingImport]),
            ])
            ->modalSubmitAction(fn (Action $action): Action|false => ($this->pendingImport['errors'] ?? ['x']) === []
                ? $action->label('Simpan, ganti isi planning')->color('success')
                : false)
            ->modalCancelActionLabel('Tutup')
            ->action(function (Action $action): void {
                Gate::authorize('ManagePlanning:TransProjectHd');
                $count = $this->runServiceAction($action, fn (): int => app(ImportProjectPlanningService::class)
                    ->apply($this->planning(), $this->pendingImport['rows'] ?? []));
                $this->pendingImport = [];
                $this->resetPlanning();
                Notification::make()->title($count.' baris planning diimport.')->success()->send();
            });
    }

    private function finalize(Action $action): void
    {
        Gate::authorize('ManagePlanning:TransProjectHd');

        $this->runServiceAction($action, fn () => app(FinalizeProjectPlanningService::class)->execute($this->planning()));

        Notification::make()->title('Planning difinalisasi. Tahap pelaksanaan dibuat atau disesuaikan.')->success()->send();
        $this->redirect(TransProjectHdResource::getUrl('view', ['record' => $this->project()]));
    }

    /**
     * Form modal tahap ($stage = baris yang diubah, null saat menambah; $parent = tahap induk saat menambah
     * sub-pekerjaan). Bobot hanya untuk tahap; tanggal hanya untuk baris daun. Tanggal bawaan mengikuti
     * periode project dan dibatasi di dalamnya.
     *
     * @return array<int, mixed>
     */
    private function stageFormComponents(?TransProjectPlanningDt $stage, ?TransProjectPlanningDt $parent = null): array
    {
        $project = $this->project();
        $start = $project->start_date->toDateString();
        // Akhir hari: nilai tersimpan diisi jam saat ini oleh state cast Filament, jadi batas tanggal saja
        // akan menolak tahap yang berakhir tepat di tanggal selesai project.
        $end = $project->end_date->copy()->endOfDay()->toDateTimeString();
        $isSubStage = $parent !== null || $stage?->parent_id !== null;
        $hasChildren = $stage !== null && $this->childCount($stage) > 0;

        return [
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('work_name')->label($isSubStage ? 'Nama Sub-pekerjaan' : 'Nama Tahap')->required()->maxLength(128)->columnSpanFull(),
                TextInput::make('progress_weight')->label('Bobot')->suffix('%')->integer()->minValue(1)->maxValue(100)->required()
                    ->visible(! $isSubStage)
                    ->helperText(fn (): string => sprintf(
                        'Total bobot tahap lain: %d%%.%s',
                        $this->planning()->totalWeight() - (int) $stage?->progress_weight,
                        $hasChildren ? ' Dibagi rata ke '.$this->childCount($stage).' sub-pekerjaan.' : '',
                    ))
                    ->columnSpanFull(),
                // Tanpa isi tanggal otomatis (paket 08 §8.6): baris baru kosong, kecuali sub-pekerjaan yang mewarisi
                // tanggal tahap induknya.
                DatePicker::make('start_date')->label('Mulai')->native(false)->minDate($start)->maxDate($end)
                    ->visible(! $hasChildren)
                    ->default($parent?->start_date?->toDateString())
                    ->helperText($parent?->start_date !== null && $stage === null ? 'Bawaan: tanggal mulai tahap' : 'Boleh dikosongkan, lalu seret di Gantt'),
                DatePickerWithPresets::make('end_date')->label('Selesai')->minDate($start)->maxDate($end)
                    ->visible(! $hasChildren)
                    ->presetDays([3, 7, 10, 14])->presetMonths([1, 2, 3])->presetRelativeTo('start_date', 'Mulai')
                    ->afterOrEqual('start_date')
                    ->default($parent?->end_date?->toDateString())
                    ->helperText($parent?->end_date !== null && $stage === null ? 'Bawaan: tanggal selesai tahap' : 'Boleh dikosongkan'),
                TextEntry::make('derived_dates')->label('Jadwal')->columnSpanFull()
                    ->visible($hasChildren)
                    ->state(fn (): string => $stage?->start_date && $stage?->end_date
                        ? $stage->start_date->translatedFormat('d M Y').' – '.$stage->end_date->translatedFormat('d M Y').' (otomatis dari sub-pekerjaan)'
                        : 'Otomatis dari sub-pekerjaan (belum ada yang bertanggal)'),
                PointListRepeater::make('work_detail')->label('Poin Pekerjaan')->columnSpanFull()
                    ->visible(! $hasChildren),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Contoh: "29 hari (27 Nov – 25 Des 2026)". "—" bila belum ada tahap bertanggal.
     */
    /** @return array{start: string, end: string, days: string} */
    private function scheduleSpan(): array
    {
        $stages = $this->planning()->stages()->whereNotNull('start_date')->whereNotNull('end_date')->get(['start_date', 'end_date']);

        if ($stages->isEmpty()) {
            return ['start' => '—', 'end' => '—', 'days' => '—'];
        }

        $start = $stages->min('start_date');
        $end = $stages->max('end_date');

        return [
            'start' => $start->translatedFormat('d M Y'),
            'end' => $end->translatedFormat('d M Y'),
            'days' => ($start->diffInDays($end) + 1).' hari',
        ];
    }

    private function project(): TransProjectHd
    {
        /** @var TransProjectHd */
        return $this->getRecord();
    }

    private function planning(): ?TransProjectPlanningHd
    {
        return $this->planningCache ??= $this->project()->planning()->with(['status', 'finalizedBy'])->first();
    }

    private function resetPlanning(): void
    {
        $this->planningCache = null;
        $this->treeCache = null;
    }

    /**
     * Penanda baris revisi yang tahap pelaksanaannya sudah selesai atau ditagih; null bila belum.
     */
    private function executionDoneLabel(TransProjectPlanningDt $record): ?string
    {
        $execution = $record->revisedFrom?->executionStage;

        return match (true) {
            $execution === null => null,
            $execution->isLocked() => 'Sudah ditagih di pelaksanaan · tidak bisa dihapus',
            $execution->isChecked() => 'Sudah selesai di pelaksanaan · tidak bisa dihapus',
            default => null,
        };
    }

    private function childCount(TransProjectPlanningDt $stage): int
    {
        return $this->tree()['children'][$stage->id] ?? 0;
    }

    /**
     * Nomor tampilan, bobot efektif, dan jumlah sub-pekerjaan per baris; dihitung sekali per render.
     *
     * @return array{numbers: array<int, string>, weights: array<int, float>, children: array<int, int>, stages: int, subStages: int}
     */
    private function tree(): array
    {
        return $this->treeCache ??= (function (): array {
            $stages = $this->planning()->stages()->get(['id', 'parent_id', 'sequence', 'progress_weight']);

            return [
                'numbers' => TransProjectPlanningDt::displayNumbers($stages),
                'weights' => TransProjectPlanningDt::effectiveWeights($stages),
                'children' => $stages->whereNotNull('parent_id')->countBy('parent_id')->all(),
                'stages' => $stages->whereNull('parent_id')->count(),
                'subStages' => $stages->whereNotNull('parent_id')->count(),
            ];
        })();
    }

    private function isFinal(): bool
    {
        return (bool) $this->planning()?->isFinal();
    }

    private function canManage(): bool
    {
        return ! $this->isFinal() && Gate::allows('ManagePlanning:TransProjectHd');
    }

    /** @return list<string> */
    private function missingRequirements(): array
    {
        return app(FinalizeProjectPlanningService::class)->missingRequirements($this->planning(), $this->project());
    }
}
