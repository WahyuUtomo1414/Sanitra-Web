<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\PlanningStatus;
use App\Filament\Forms\Components\DatePickerWithPresets;
use App\Filament\Forms\Components\PointListRepeater;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\Project\FinalizeProjectPlanningService;
use App\Services\Project\SaveProjectPlanningService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * Halaman Planning project Konstruksi (paket B). Project selain Konstruksi → 403;
 * project Konstruksi tanpa planning (dibuat sebelum paket B) → 404.
 *
 * Tahap planning tampil sebagai tabel: tambah/ubah lewat modal, hapus, dan urutkan dengan seret. Setiap aksi
 * langsung tersimpan (planning Draft), sehingga tidak ada tombol Simpan Draft.
 */
class ManageProjectPlanning extends Page implements HasTable
{
    use InteractsWithRecord, InteractsWithTable, NotifiesServiceErrors;

    protected static string $resource = TransProjectHdResource::class;

    private ?TransProjectPlanningHd $planningCache = null;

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
                        ->state(fn (): string => $this->isFinal() ? PlanningStatus::Final->label() : PlanningStatus::Draft->label())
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
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Tahap planning')
            ->description(fn (): ?string => $this->canManage() ? 'Seret ikon urutan untuk mengubah urutan tahap (sub-pekerjaan ikut tahapnya). Bobot tahap dibagi rata ke sub-pekerjaannya; tanggal tahap yang punya sub-pekerjaan dihitung dari sub-pekerjaannya.' : null)
            ->query(fn () => TransProjectPlanningDt::query()->where('planning_hd_id', $this->planning()->getKey()))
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
                    ->description(fn (TransProjectPlanningDt $record): ?string => $record->notes)
                    ->summarize(Summarizer::make()->label('Jumlah')
                        ->using(fn (): string => sprintf('%d tahap, %d sub-pekerjaan', $this->tree()['stages'], $this->tree()['subStages']))),
                TextColumn::make('progress_weight')->label('Bobot')->alignEnd()
                    ->formatStateUsing(fn (TransProjectPlanningDt $record): string => $record->parent_id !== null
                        ? Number::format($this->tree()['weights'][$record->id] ?? 0, maxPrecision: 2, locale: 'id').'%'
                        : $record->progress_weight.'%')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $record->parent_id !== null || $this->childCount($record) > 0 ? 'gray' : null)
                    ->summarize(Sum::make()->label('Total')->suffix('%')),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('Belum diisi'),
                TextColumn::make('end_date')->label('Selesai')->date('d M Y')
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('Belum diisi'),
                TextColumn::make('duration')->label('Durasi')
                    ->state(fn (TransProjectPlanningDt $record): ?string => $record->durationDays() > 0 ? $record->durationDays().' hari' : null)
                    ->placeholder('—')
                    // Rentang jadwal (mulai paling awal s.d. selesai paling akhir), bukan jumlah durasi:
                    // tahap yang tumpang tindih akan terhitung berkali-kali bila dijumlahkan.
                    ->summarize(Summarizer::make()->label('Rentang')->using(fn (): string => $this->scheduleSpanLabel())),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->wrap()
                    ->state(fn (TransProjectPlanningDt $record): array => $this->childCount($record) > 0
                        ? [sprintf('%d sub-pekerjaan', $this->childCount($record))]
                        : ($record->work_detail ?? []))
                    ->bulleted(fn (TransProjectPlanningDt $record): bool => $this->childCount($record) === 0)
                    ->listWithLineBreaks()->limitList(3)->expandableLimitedList()
                    ->color(fn (TransProjectPlanningDt $record): ?string => $this->childCount($record) > 0 ? 'gray' : null)
                    ->placeholder('—'),
            ])
            ->headerActions([
                Action::make('fillEmptyDates')->label('Isi Tanggal Kosong')->icon('heroicon-o-calendar-days')
                    ->color('gray')->outlined()
                    ->visible(fn (): bool => $this->canManage() && $this->planning()->stages()
                        ->where(fn ($query) => $query->whereNull('start_date')->orWhereNull('end_date'))->exists())
                    ->requiresConfirmation()
                    ->modalHeading('Isi tanggal kosong?')
                    ->modalDescription('Tahap dan sub-pekerjaan yang belum punya tanggal diisi berurutan sampai akhir periode project. Tanggal yang sudah diisi tidak berubah.')
                    ->modalSubmitActionLabel('Ya, isi')
                    ->action(function (Action $action): void {
                        Gate::authorize('ManagePlanning:TransProjectHd');
                        $filled = $this->runServiceAction($action, fn (): int => app(SaveProjectPlanningService::class)->fillEmptyDates($this->planning()));
                        Notification::make()->title($filled.' tahap diisi tanggal periode project.')->success()->send();
                        $this->resetPlanning();
                    }),
                CreateAction::make()->label('Tambah Tahap')
                    ->visible(fn (): bool => $this->canManage())
                    ->schema(fn (): array => $this->stageFormComponents(null))
                    ->using(function (array $data, Action $action): TransProjectPlanningDt {
                        Gate::authorize('ManagePlanning:TransProjectHd');

                        return $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                            ->saveStage($this->planning(), $data));
                    })
                    ->after(fn () => $this->resetPlanning())
                    ->createAnother(false),
            ])
            ->recordActions([
                Action::make('addSubStage')->label('Sub')->tooltip('Tambah sub-pekerjaan')
                    ->icon(Heroicon::OutlinedPlus)->color('gray')
                    ->visible(fn (TransProjectPlanningDt $record): bool => $this->canManage() && $record->parent_id === null)
                    ->modalHeading(fn (TransProjectPlanningDt $record): string => 'Tambah sub-pekerjaan: '.($this->tree()['numbers'][$record->id] ?? '').' '.$record->work_name)
                    ->modalDescription('Bobot tahap dibagi rata ke sub-pekerjaannya; tanggal tahap mengikuti sub-pekerjaannya.')
                    ->schema(fn (TransProjectPlanningDt $record): array => $this->stageFormComponents(null, $record))
                    ->modalSubmitActionLabel('Simpan')
                    ->action(function (TransProjectPlanningDt $record, array $data, Action $action): void {
                        Gate::authorize('ManagePlanning:TransProjectHd');
                        $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                            ->saveStage($this->planning(), [...$data, 'parent_id' => $record->id]));
                        Notification::make()->title('Sub-pekerjaan ditambahkan.')->success()->send();
                        $this->resetPlanning();
                    }),
                EditAction::make()
                    ->visible(fn (): bool => $this->canManage())
                    ->schema(fn (TransProjectPlanningDt $record): array => $this->stageFormComponents($record))
                    ->modalHeading(fn (TransProjectPlanningDt $record): string => ($record->parent_id !== null ? 'Ubah Sub-pekerjaan ' : 'Ubah Tahap ').($this->tree()['numbers'][$record->id] ?? $record->sequence).' · '.$record->work_name)
                    // Tanggal kosong: Mulai sehari setelah tahap sebelumnya selesai, Selesai = selesai project.
                    ->mutateRecordDataUsing(fn (array $data, TransProjectPlanningDt $record): array => [
                        ...$data,
                        'start_date' => $data['start_date'] ?? app(SaveProjectPlanningService::class)
                            ->suggestedStartDate($this->planning(), $this->project(), $record->sequence)->toDateString(),
                        'end_date' => $data['end_date'] ?? $this->project()->end_date->toDateString(),
                    ])
                    ->using(function (TransProjectPlanningDt $record, array $data, Action $action): TransProjectPlanningDt {
                        Gate::authorize('ManagePlanning:TransProjectHd');

                        return $this->runServiceAction($action, fn (): TransProjectPlanningDt => app(SaveProjectPlanningService::class)
                            ->saveStage($this->planning(), $data, $record));
                    })
                    ->after(fn () => $this->resetPlanning()),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(fn (TransProjectPlanningDt $record): string => 'Hapus '.($record->parent_id !== null ? 'sub-pekerjaan ' : 'tahap ').$record->work_name.'?')
                    ->modalDescription(fn (TransProjectPlanningDt $record): string => $this->childCount($record) > 0
                        ? sprintf('Tahap ini punya %d sub-pekerjaan yang ikut terhapus.', $this->childCount($record))
                        : 'Baris ini dihapus dari planning.')
                    ->using(function (TransProjectPlanningDt $record, Action $action): bool {
                        Gate::authorize('ManagePlanning:TransProjectHd');
                        $this->runServiceAction($action, fn () => app(SaveProjectPlanningService::class)->deleteStage($this->planning(), $record));

                        return true;
                    })
                    ->after(fn () => $this->resetPlanning()),
            ])
            ->emptyStateHeading('Belum ada tahap')
            ->emptyStateDescription('Tambahkan tahap planning, lalu lengkapi bobot dan tanggalnya.');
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
            Action::make('finalizePlanning')->label('Finalisasi')->color('success')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => $this->canManage() && $this->missingRequirements() === [])
                ->requiresConfirmation()
                ->modalHeading('Finalisasi planning')
                ->modalDescription(fn (): string => sprintf(
                    'Planning akan dikunci sebagai baseline dan %d tahap pelaksanaan dibuat. Planning final tidak dapat diubah.',
                    $this->planning()->stages()->count(),
                ))
                ->action(fn (Action $action) => $this->finalize($action)),
        ];
    }

    public function finalize(Action $action): void
    {
        Gate::authorize('ManagePlanning:TransProjectHd');

        $this->runServiceAction($action, fn () => app(FinalizeProjectPlanningService::class)->execute($this->planning()));

        Notification::make()->title('Planning difinalisasi. Tahap pelaksanaan dibuat.')->success()->send();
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
                DatePicker::make('start_date')->label('Mulai')->native(false)->minDate($start)->maxDate($end)
                    ->visible(! $hasChildren)
                    ->default(fn (): string => $parent?->start_date?->toDateString() ?? app(SaveProjectPlanningService::class)
                        ->suggestedStartDate($this->planning(), $project)->toDateString())
                    ->helperText($parent !== null ? 'Bawaan: tanggal mulai tahap' : 'Bawaan: sehari setelah tahap sebelumnya selesai'),
                DatePickerWithPresets::make('end_date')->label('Selesai')->minDate($start)->maxDate($end)
                    ->visible(! $hasChildren)
                    ->presetDays([3, 7, 10, 14])->presetMonths([1, 2, 3])->presetRelativeTo('start_date', 'Mulai')
                    ->afterOrEqual('start_date')
                    ->default($parent?->end_date?->toDateString() ?? $project->end_date->toDateString())
                    ->helperText($parent !== null ? 'Bawaan: tanggal selesai tahap' : 'Bawaan: tanggal selesai project'),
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
    private function scheduleSpanLabel(): string
    {
        $stages = $this->planning()->stages()->whereNotNull('start_date')->whereNotNull('end_date')->get(['start_date', 'end_date']);

        if ($stages->isEmpty()) {
            return '—';
        }

        $start = $stages->min('start_date');
        $end = $stages->max('end_date');

        return sprintf('%d hari (%s – %s)', $start->diffInDays($end) + 1, $start->translatedFormat('d M'), $end->translatedFormat('d M Y'));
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
