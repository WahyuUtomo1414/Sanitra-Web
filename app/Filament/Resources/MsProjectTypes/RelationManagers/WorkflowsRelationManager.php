<?php

namespace App\Filament\Resources\MsProjectTypes\RelationManagers;

use App\Enums\ProjectCategory;
use App\Filament\Forms\Components\PointListRepeater;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;

/**
 * Template tahap pekerjaan per tipe project. Disalin ke tahap project (Konsultan) atau ke planning (Konstruksi)
 * saat project dibuat. Support Service tidak memakai tahap, jadi tab ini disembunyikan untuk alur itu.
 * Konstruksi memakai ConstructionWorkflowsRelationManager (tahap bertingkat).
 */
class WorkflowsRelationManager extends RelationManager
{
    protected static string $relationship = 'workflows';

    protected static ?string $title = 'Tahap Pekerjaan';

    protected static ?string $modelLabel = 'tahap';

    /** Urutan tahap terhapus dipindah ke atas angka ini agar nomornya bisa dipakai lagi (unique type_id + sequence). */
    private const DELETED_SEQUENCE_OFFSET = 1_000_000;

    /** @var array{stages: int, active: int, points: int, withoutDetail: int}|null */
    private ?array $workflowSummaryCache = null;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof MsProjectType
            && ! in_array($ownerRecord->category, [ProjectCategory::SupportService, ProjectCategory::Konstruksi], true)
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
            TextInput::make('name')->label('Nama Tahap')->required()->maxLength(255),
            TextInput::make('sequence')->label('Urutan')->integer()->minValue(1)->required()
                ->default(fn (): int => (int) $this->getOwnerRecord()->workflows()->max('sequence') + 1)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('type_id', $this->getOwnerRecord()->getKey()))
                ->validationMessages(['unique' => 'Urutan ini sudah dipakai tahap lain.']),
            TextInput::make('progress_weight')->label('Bobot')->integer()->minValue(0)->maxValue(100)->suffix('%')->required()
                ->helperText(fn (?MsProjectWorkflow $record): string => sprintf(
                    'Total bobot tahap lain: %d%%. Total semua tahap harus 100%%.',
                    $this->getOwnerRecord()->workflows()->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->sum('progress_weight'),
                )),
            Toggle::make('active')->label('Aktif')->default(true)->inline(false),
            Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
            PointListRepeater::make('work_detail')->label('Detail Pekerjaan')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Total bobot tahap aktif harus 100% sebelum tipe ini dipakai membuat project. Seret ikon urutan untuk menaikkan atau menurunkan tahap.')
            ->defaultSort('sequence')
            ->reorderable('sequence', fn (): bool => $this->canReorderWorkflows())
            ->paginated(false)
            ->columns([
                TextColumn::make('sequence')->label('No')->width('1%'),
                TextColumn::make('name')->label('Nama Tahap')->wrap()
                    ->description(fn (MsProjectWorkflow $record): ?string => $record->description)
                    ->summarize(Summarizer::make()->label('Jumlah tahap')
                        ->using(fn (): string => sprintf('%d tahap', $this->workflowSummary()['stages']))),
                TextColumn::make('progress_weight')->label('Bobot')->suffix('%')
                    ->summarize(Sum::make()->label('Total')->suffix('%')),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->listWithLineBreaks()->bulleted()->placeholder('—')->wrap()
                    ->summarize(Summarizer::make()->label('Jumlah poin')
                        ->using(fn (): string => sprintf('%d poin (%d tahap tanpa detail)', $this->workflowSummary()['points'], $this->workflowSummary()['withoutDetail']))),
                IconColumn::make('active')->label('Aktif')->boolean()
                    ->summarize(Summarizer::make()->label('Aktif')
                        ->using(fn (): string => sprintf('%d dari %d', $this->workflowSummary()['active'], $this->workflowSummary()['stages']))),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Tahap'),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat')->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('sequence')->label('Urutan'),
                        TextEntry::make('progress_weight')->label('Bobot')->suffix('%'),
                        TextEntry::make('name')->label('Nama Tahap'),
                        IconEntry::make('active')->label('Aktif')->boolean(),
                        TextEntry::make('description')->label('Deskripsi')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('work_detail')->label('Detail Pekerjaan')->listWithLineBreaks()->bulleted()
                            ->placeholder('—')->columnSpanFull(),
                        TextEntry::make('createdBy.name')->label('Dibuat Oleh')->placeholder('—')
                            ->helperText(fn (MsProjectWorkflow $record): ?string => $record->created_at?->translatedFormat('d M Y H:i')),
                        TextEntry::make('updatedBy.name')->label('Diubah Oleh')->placeholder('—')
                            ->helperText(fn (MsProjectWorkflow $record): ?string => $record->updated_by ? $record->updated_at?->translatedFormat('d M Y H:i') : null),
                    ]),
                ]),
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (MsProjectWorkflow $record): bool {
                        return DB::transaction(function () use ($record): bool {
                            $record->update(['sequence' => self::DELETED_SEQUENCE_OFFSET + $record->getKey()]);
                            $deleted = (bool) $record->delete();
                            $this->resequence($this->getOwnerRecord()->workflows()->orderBy('sequence')->pluck('id')->all());

                            return $deleted;
                        });
                    }),
            ]);
    }

    /**
     * Angka ringkasan tabel, dihitung sekali per render.
     *
     * @return array{stages: int, active: int, points: int, withoutDetail: int}
     */
    private function workflowSummary(): array
    {
        return $this->workflowSummaryCache ??= (function (): array {
            $workflows = $this->getOwnerRecord()->workflows()->get(['id', 'active', 'work_detail']);

            return [
                'stages' => $workflows->count(),
                'active' => $workflows->where('active', true)->count(),
                'points' => $workflows->sum(fn (MsProjectWorkflow $workflow): int => count($workflow->work_detail ?? [])),
                'withoutDetail' => $workflows->filter(fn (MsProjectWorkflow $workflow): bool => blank($workflow->work_detail))->count(),
            ];
        })();
    }

    /**
     * Urutan baru dari seret-lepas. Bawaan Filament mengubah urutan baris satu per satu sehingga bentrok dengan
     * unique (type_id, sequence); di sini semua tahap dipindah ke angka sementara dulu, baru diberi 1..n.
     *
     * @param  array<int, int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        abort_unless($this->canReorderWorkflows(), 403);

        $activeIds = $this->getOwnerRecord()->workflows()->pluck('id')->map(fn (int $id): string => (string) $id);
        $order = array_values(array_map('strval', $order));

        if (count($order) !== $activeIds->count() || $activeIds->diff($order)->isNotEmpty()) {
            return;
        }

        $this->resequence($order);
    }

    private function canReorderWorkflows(): bool
    {
        return (bool) auth()->user()?->can('Update:MsProjectWorkflow');
    }

    /** @param  array<int, int|string>  $orderedIds  ID tahap aktif dalam urutan baru. */
    private function resequence(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            $workflows = $this->getOwnerRecord()->workflows();
            $temporary = self::DELETED_SEQUENCE_OFFSET / 2;

            foreach ($orderedIds as $id) {
                (clone $workflows)->whereKey($id)->update(['sequence' => ++$temporary]);
            }

            foreach (array_values($orderedIds) as $index => $id) {
                (clone $workflows)->whereKey($id)->update(['sequence' => $index + 1]);
            }
        });
    }
}
