<?php

namespace App\Filament\Resources\MsProjectTypes\RelationManagers;

use App\Enums\ProjectCategory;
use App\Filament\Forms\Components\PointListRepeater;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/**
 * Template tahap pekerjaan per tipe project. Disalin ke tahap project (Konsultan) atau ke planning (Konstruksi)
 * saat project dibuat. Support Service tidak memakai tahap, jadi tab ini disembunyikan untuk alur itu.
 */
class WorkflowsRelationManager extends RelationManager
{
    protected static string $relationship = 'workflows';

    protected static ?string $title = 'Tahap Pekerjaan';

    protected static ?string $modelLabel = 'tahap';

    /** Urutan tahap terhapus dipindah ke atas angka ini agar nomornya bisa dipakai lagi (unique type_id + sequence). */
    private const DELETED_SEQUENCE_OFFSET = 1_000_000;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof MsProjectType
            && $ownerRecord->category !== ProjectCategory::SupportService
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
            ->description('Total bobot tahap aktif harus 100% sebelum tipe ini dipakai membuat project.')
            ->defaultSort('sequence')
            ->paginated(false)
            ->columns([
                TextColumn::make('sequence')->label('No')->width('1%'),
                TextColumn::make('name')->label('Nama Tahap')->wrap()
                    ->description(fn (MsProjectWorkflow $record): ?string => $record->description),
                TextColumn::make('progress_weight')->label('Bobot')->suffix('%')
                    ->summarize(Sum::make()->label('Total')->suffix('%')),
                TextColumn::make('work_detail')->label('Detail Pekerjaan')->listWithLineBreaks()->bulleted()->placeholder('—')->wrap(),
                IconColumn::make('active')->label('Aktif')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Tahap'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (MsProjectWorkflow $record): bool {
                        $record->update(['sequence' => self::DELETED_SEQUENCE_OFFSET + $record->getKey()]);

                        return (bool) $record->delete();
                    }),
            ]);
    }
}
