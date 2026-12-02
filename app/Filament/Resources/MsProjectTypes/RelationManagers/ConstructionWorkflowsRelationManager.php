<?php

namespace App\Filament\Resources\MsProjectTypes\RelationManagers;

use App\Enums\ProjectCategory;
use App\Filament\Forms\Components\PointListRepeater;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;
use App\Services\Project\StageTree;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * Tab Tahap Pekerjaan untuk tipe Konstruksi: tahap (No 1) dan sub-pekerjaan (No 1.1), maksimal 2 level.
 * Bobot hanya diisi di tahap; sub-pekerjaan mendapat bobot tahap dibagi rata (dihitung, disimpan 0).
 * Konsultan memakai WorkflowsRelationManager yang datar (docs/task/konstruksi-bertingkat/02-master-tahap.md).
 */
class ConstructionWorkflowsRelationManager extends RelationManager
{
    protected static string $relationship = 'workflows';

    protected static ?string $title = 'Tahap Pekerjaan';

    protected static ?string $modelLabel = 'tahap';

    /** Sama dengan WorkflowsRelationManager: tahap terhapus disimpan di 1.000.000 + id (unique type_id + sequence). */
    private const DELETED_SEQUENCE_OFFSET = 1_000_000;

    /** @var array{numbers: array<int, string>, weights: array<int, float>, children: array<int, int>, stages: int, subStages: int, active: int, total: int}|null */
    private ?array $treeCache = null;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof MsProjectType
            && $ownerRecord->category === ProjectCategory::Konstruksi
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    /** Tahap bisa dikelola langsung dari halaman Lihat, tidak hanya dari halaman Ubah. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(fn (?MsProjectWorkflow $record): string => $record?->isSubStage() ? 'Nama Sub-pekerjaan' : 'Nama Tahap')
                ->required()->maxLength(255)->autofocus(),
            TextInput::make('progress_weight')->label('Bobot')->integer()->minValue(1)->suffix('%')->required()
                ->maxValue(fn (?MsProjectWorkflow $record): int => max(0, 100 - $this->otherStagesWeight($record)))
                ->validationMessages(['max' => 'Total bobot semua tahap tidak boleh lebih dari 100%. Sisa bobot yang tersedia: :max%.'])
                ->visible(fn (?MsProjectWorkflow $record): bool => ! $record?->isSubStage())
                ->helperText(fn (?MsProjectWorkflow $record): string => sprintf(
                    'Total bobot tahap lain: %d%%, sisa %d%%. Total semua tahap harus 100%%. Bobot dibagi rata ke sub-pekerjaannya.',
                    $this->otherStagesWeight($record),
                    max(0, 100 - $this->otherStagesWeight($record)),
                )),
            Toggle::make('active')->label('Aktif')->default(true)->inline(false),
            Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull()
                ->visible(fn (?MsProjectWorkflow $record): bool => ! $record?->isSubStage()),
            PointListRepeater::make('work_detail')->label('Poin Pekerjaan')->columnSpanFull()
                ->helperText(fn (?MsProjectWorkflow $record): string => $record?->isSubStage()
                    ? 'Opsional, rincian teks di bawah sub-pekerjaan ini.'
                    : 'Opsional. Bila tahap perlu dipecah dan dipantau terpisah, pakai Tambah Sub.')
                ->visible(fn (?MsProjectWorkflow $record): bool => $record === null || ! $record->isParent()),
        ]);
    }

    /** Jumlah bobot tahap induk lain (tanpa tahap yang sedang diubah). */
    private function otherStagesWeight(?MsProjectWorkflow $record): int
    {
        return (int) $this->getOwnerRecord()->workflows()->roots()
            ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
            ->sum('progress_weight');
    }

    /**
     * @return list<mixed>
     */
    private function subStageFormComponents(): array
    {
        return [
            TextInput::make('name')->label('Nama Sub-pekerjaan')->required()->maxLength(255)->autofocus(),
            Toggle::make('active')->label('Aktif')->default(true)->inline(false),
            PointListRepeater::make('work_detail')->label('Poin Pekerjaan')->columnSpanFull()
                ->helperText('Opsional, rincian teks di bawah sub-pekerjaan ini.'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Bobot diisi di tahap (total 100%) dan dibagi rata ke sub-pekerjaannya. Seret ikon urutan untuk memindah tahap beserta sub-pekerjaannya, atau sub-pekerjaan di dalam tahapnya.')
            ->defaultSort('sequence')
            ->reorderable('sequence', fn (): bool => $this->canManage('Update'))
            ->paginated(false)
            ->columns([
                TextColumn::make('sequence')->label('No')->width('1%')
                    ->formatStateUsing(fn (MsProjectWorkflow $record): string => $this->tree()['numbers'][$record->getKey()] ?? (string) $record->sequence)
                    ->color(fn (MsProjectWorkflow $record): ?string => $record->isSubStage() ? 'gray' : null),
                TextColumn::make('name')->label('Nama')->wrap()
                    ->weight(fn (MsProjectWorkflow $record): ?string => $record->isSubStage() ? null : 'semibold')
                    ->extraAttributes(fn (MsProjectWorkflow $record): array => $record->isSubStage() ? ['style' => 'padding-inline-start: 1.5rem'] : [])
                    ->description(fn (MsProjectWorkflow $record): ?string => $record->isSubStage() ? null : $record->description)
                    ->summarize(Summarizer::make()->label('Jumlah')
                        ->using(fn (): string => sprintf('%d tahap, %d sub-pekerjaan', $this->tree()['stages'], $this->tree()['subStages']))),
                TextColumn::make('progress_weight')->label('Bobot')
                    ->formatStateUsing(fn (MsProjectWorkflow $record): string => $this->weightLabel($record))
                    ->color(fn (MsProjectWorkflow $record): ?string => $record->isSubStage() || $this->childCount($record) > 0 ? 'gray' : null)
                    ->summarize(Sum::make()->label('Total')
                        ->formatStateUsing(fn (mixed $state): string => (int) $state.'%'.((int) $state === 100 ? '' : ' · harus 100%'))),
                TextColumn::make('work_detail')->label('Detail')->wrap()->placeholder('—')
                    ->state(fn (MsProjectWorkflow $record): array => $this->childCount($record) > 0
                        ? [sprintf('%d sub-pekerjaan', $this->childCount($record))]
                        : ($record->work_detail ?? []))
                    ->listWithLineBreaks()
                    ->bulleted(fn (MsProjectWorkflow $record): bool => $this->childCount($record) === 0)
                    ->color(fn (MsProjectWorkflow $record): ?string => $this->childCount($record) > 0 ? 'gray' : null),
                IconColumn::make('active')->label('Aktif')->boolean()
                    ->summarize(Summarizer::make()->label('Aktif')
                        ->using(fn (): string => sprintf('%d dari %d', $this->tree()['active'], $this->tree()['total']))),
            ])
            ->filters([
                Filter::make('stages_only')->label('Sembunyikan sub-pekerjaan')->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNull('parent_id')),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Tahap')
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'parent_id' => null,
                        'sequence' => $this->nextTemporarySequence(),
                    ])
                    ->after(fn () => $this->resequence($this->treeOrder())),
            ])
            ->recordActions([
                Action::make('addSubStage')->label('Sub')->tooltip('Tambah sub-pekerjaan')
                    ->icon(Heroicon::OutlinedPlus)->color('gray')
                    ->visible(fn (MsProjectWorkflow $record): bool => ! $record->isSubStage() && $this->canManage('Create'))
                    ->modalHeading(fn (MsProjectWorkflow $record): string => 'Tambah sub-pekerjaan: '.$record->name)
                    ->modalDescription(fn (MsProjectWorkflow $record): string => $this->childCount($record) === 0 && filled($record->work_detail)
                        ? 'Bobot tahap akan dibagi rata ke sub-pekerjaannya. Poin teks tahap ini tetap ada; pindahkan ke sub-pekerjaan bila perlu.'
                        : 'Bobot tahap akan dibagi rata ke sub-pekerjaannya.')
                    ->schema(fn (): array => [Grid::make(2)->schema($this->subStageFormComponents())])
                    ->modalSubmitActionLabel('Simpan')
                    ->extraModalFooterActions(fn (Action $action): array => [
                        $action->makeModalSubmitAction('saveAndAddAnother', arguments: ['another' => true])->label('Simpan & tambah lagi'),
                    ])
                    ->successNotificationTitle('Sub-pekerjaan ditambahkan')
                    ->action(function (MsProjectWorkflow $record, array $data, array $arguments, Action $action, Schema $schema): void {
                        $this->createSubStage($record, $data);

                        if ($arguments['another'] ?? false) {
                            // Modal tetap terbuka dan form dikosongkan untuk sub-pekerjaan berikutnya.
                            $action->sendSuccessNotification();
                            $schema->fill();
                            $action->halt();
                        }

                        $action->success();
                    }),
                ViewAction::make()->label('Lihat')->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('sequence')->label('No')
                            ->formatStateUsing(fn (MsProjectWorkflow $record): string => $this->tree()['numbers'][$record->getKey()] ?? (string) $record->sequence),
                        TextEntry::make('parent.name')->label('Jenis')
                            ->state(fn (MsProjectWorkflow $record): string => $record->isSubStage() ? 'Sub-pekerjaan dari '.$record->parent?->name : 'Tahap'),
                        TextEntry::make('name')->label('Nama'),
                        TextEntry::make('progress_weight')->label('Bobot')
                            ->formatStateUsing(fn (MsProjectWorkflow $record): string => $this->weightLabel($record, withNote: true)),
                        IconEntry::make('active')->label('Aktif')->boolean(),
                        TextEntry::make('children_names')->label('Sub-pekerjaan')
                            ->state(fn (MsProjectWorkflow $record): array => $record->children()->pluck('name')->all())
                            ->listWithLineBreaks()->bulleted()->placeholder('—')
                            ->visible(fn (MsProjectWorkflow $record): bool => ! $record->isSubStage()),
                        TextEntry::make('description')->label('Deskripsi')->placeholder('—')->columnSpanFull()
                            ->visible(fn (MsProjectWorkflow $record): bool => ! $record->isSubStage()),
                        TextEntry::make('work_detail')->label('Poin Pekerjaan')->listWithLineBreaks()->bulleted()
                            ->placeholder('—')->columnSpanFull(),
                        TextEntry::make('createdBy.name')->label('Dibuat Oleh')->placeholder('—')
                            ->helperText(fn (MsProjectWorkflow $record): ?string => $record->created_at?->translatedFormat('d M Y H:i')),
                        TextEntry::make('updatedBy.name')->label('Diubah Oleh')->placeholder('—')
                            ->helperText(fn (MsProjectWorkflow $record): ?string => $record->updated_by ? $record->updated_at?->translatedFormat('d M Y H:i') : null),
                    ]),
                ]),
                EditAction::make()
                    ->mutateDataUsing(fn (array $data, MsProjectWorkflow $record): array => $record->isSubStage()
                        ? [...$data, 'progress_weight' => 0]
                        : $data)
                    ->after(fn () => $this->treeCache = null),
                DeleteAction::make()
                    ->modalDescription(fn (MsProjectWorkflow $record): string => $this->childCount($record) > 0
                        ? sprintf('Tahap ini punya %d sub-pekerjaan yang ikut terhapus.', $this->childCount($record))
                        : 'Yakin ingin menghapus baris ini?')
                    ->using(fn (MsProjectWorkflow $record): bool => $this->deleteWithChildren($record)),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createSubStage(MsProjectWorkflow $parent, array $data): void
    {
        abort_unless($this->canManage('Create'), 403);

        DB::transaction(function () use ($parent, $data): void {
            $subStage = new MsProjectWorkflow([
                'type_id' => $this->getOwnerRecord()->getKey(),
                'name' => $data['name'],
                'active' => (bool) ($data['active'] ?? true),
                'work_detail' => $data['work_detail'] ?? [],
                'progress_weight' => 0,
            ]);

            StageTree::assertValidParent($subStage, $parent->refresh(), $this->getOwnerRecord()->category, 'name');

            $subStage->parent_id = $parent->getKey();
            $subStage->sequence = $this->nextTemporarySequence();
            $subStage->save();

            $this->resequence($this->treeOrder());
        });
    }

    private function deleteWithChildren(MsProjectWorkflow $record): bool
    {
        return DB::transaction(function () use ($record): bool {
            foreach ([...$record->children()->get(), $record] as $row) {
                $row->update(['sequence' => self::DELETED_SEQUENCE_OFFSET + $row->getKey()]);
                $row->delete();
            }

            $this->resequence($this->treeOrder());

            return true;
        });
    }

    /**
     * Urutan baru dari seret-lepas. Tahap membawa sub-pekerjaannya; sub-pekerjaan hanya berpindah di dalam
     * tahapnya (posisi relatifnya terhadap saudara dipakai, posisi terhadap tahap lain diabaikan).
     * Bila sub-pekerjaan sedang disembunyikan filter, urutannya dipertahankan.
     *
     * @param  array<int, int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        abort_unless($this->canManage('Update'), 403);

        $rows = $this->getOwnerRecord()->workflows()->orderBy('sequence')->get(['id', 'parent_id', 'sequence']);
        $order = array_values(array_map('intval', $order));

        if (collect($order)->diff($rows->pluck('id'))->isNotEmpty()) {
            return;
        }

        $position = array_flip($order);
        $rank = fn (MsProjectWorkflow $row): float => $position[$row->getKey()] ?? (count($order) + $row->sequence);

        $this->resequence($this->treeOrder($rows->sortBy($rank)->values()));
    }

    /**
     * ID tahap aktif dalam urutan datar: tiap tahap diikuti sub-pekerjaannya.
     *
     * @param  Collection<int, MsProjectWorkflow>|null  $rows  Urutan sumber; bawaan urutan sequence sekarang.
     * @return list<int>
     */
    private function treeOrder(?Collection $rows = null): array
    {
        $rows ??= $this->getOwnerRecord()->workflows()->orderBy('sequence')->get(['id', 'parent_id', 'sequence']);
        $ids = $rows->pluck('id');
        $isChild = fn (MsProjectWorkflow $row): bool => $row->parent_id !== null && $ids->contains($row->parent_id);

        $order = [];
        foreach ($rows->reject($isChild) as $root) {
            $order[] = $root->getKey();
            foreach ($rows->filter(fn (MsProjectWorkflow $row): bool => $isChild($row) && $row->parent_id === $root->getKey()) as $child) {
                $order[] = $child->getKey();
            }
        }

        return $order;
    }

    /** @param  list<int>  $orderedIds  ID tahap aktif dalam urutan baru. */
    private function resequence(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            $workflows = $this->getOwnerRecord()->workflows();
            $temporary = self::DELETED_SEQUENCE_OFFSET / 2;

            foreach ($orderedIds as $id) {
                (clone $workflows)->whereKey($id)->update(['sequence' => ++$temporary]);
            }

            foreach ($orderedIds as $index => $id) {
                (clone $workflows)->whereKey($id)->update(['sequence' => $index + 1]);
            }
        });

        $this->treeCache = null;
    }

    /** Urutan sementara untuk baris baru (di bawah angka baris terhapus), dirapikan lewat resequence. */
    private function nextTemporarySequence(): int
    {
        return (int) $this->getOwnerRecord()->workflows()->where('sequence', '<', self::DELETED_SEQUENCE_OFFSET / 2)->max('sequence') + 1;
    }

    private function weightLabel(MsProjectWorkflow $record, bool $withNote = false): string
    {
        $weight = $this->tree()['weights'][$record->getKey()] ?? null;

        if ($record->isSubStage()) {
            return $weight === null
                ? '— (tidak aktif)'
                : $this->percent($weight).($withNote ? ' (otomatis dari bobot tahap)' : '');
        }

        $label = $record->progress_weight.'%';

        return $this->childCount($record) > 0 && $withNote
            ? $label.' (dibagi ke '.$this->childCount($record).' sub-pekerjaan)'
            : $label;
    }

    private function percent(float $value): string
    {
        return Number::format($value, maxPrecision: 2, locale: 'id').'%';
    }

    private function childCount(MsProjectWorkflow $record): int
    {
        return $this->tree()['children'][$record->getKey()] ?? 0;
    }

    /**
     * Nomor tampilan, bobot efektif, dan jumlah sub-pekerjaan aktif; dihitung sekali per render.
     * Bobot efektif hanya memperhitungkan baris aktif (sub-pekerjaan nonaktif tidak disalin ke planning).
     *
     * @return array{numbers: array<int, string>, weights: array<int, float>, children: array<int, int>, stages: int, subStages: int, active: int, total: int}
     */
    private function tree(): array
    {
        return $this->treeCache ??= (function (): array {
            $rows = $this->getOwnerRecord()->workflows()->orderBy('sequence')->get(['id', 'parent_id', 'sequence', 'progress_weight', 'active']);
            $activeRows = $rows->where('active', true)->values();
            $activeIds = $activeRows->pluck('id');

            return [
                'numbers' => MsProjectWorkflow::displayNumbers($rows),
                'weights' => MsProjectWorkflow::effectiveWeights($activeRows->filter(
                    fn (MsProjectWorkflow $row): bool => $row->parent_id === null || $activeIds->contains($row->parent_id),
                )->values()),
                'children' => $rows->whereNotNull('parent_id')->countBy('parent_id')->all(),
                'stages' => $rows->whereNull('parent_id')->count(),
                'subStages' => $rows->whereNotNull('parent_id')->count(),
                'active' => $activeRows->count(),
                'total' => $rows->count(),
            ];
        })();
    }

    private function canManage(string $ability): bool
    {
        return (bool) auth()->user()?->can($ability.':MsProjectWorkflow');
    }
}
