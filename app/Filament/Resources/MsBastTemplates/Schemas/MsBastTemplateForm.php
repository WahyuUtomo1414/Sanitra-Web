<?php

namespace App\Filament\Resources\MsBastTemplates\Schemas;

use App\Models\MsBastItem;
use App\Models\MsProjectType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsBastTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama')
                ->description('Perubahan template hanya berlaku untuk BAST yang dibuat setelahnya.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->validationMessages(['unique' => 'Kode template sudah dipakai.']),
                    TextInput::make('name')
                        ->label('Nama Template')
                        ->placeholder('Contoh: BAST I')
                        ->required()
                        ->maxLength(128),
                    Select::make('project_type_id')
                        ->label('Tipe Project')
                        ->options(fn () => MsProjectType::query()->where('active', true)->orderBy('name')->pluck('name', 'id'))
                        ->placeholder('Semua tipe project')
                        ->helperText('Kosongkan bila template berlaku untuk semua tipe project.'),
                    TextInput::make('document_title')
                        ->label('Judul Dokumen')
                        ->helperText('Judul yang tercetak di PDF.')
                        ->default('Berita Acara Serah Terima Pekerjaan')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('active')
                        ->label('Aktif')
                        ->helperText('Template nonaktif tidak dapat dipakai untuk BAST baru.')
                        ->default(true)
                        ->inline(false),
                ]),

            Section::make('Daftar Butir')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('details')
                        ->label('Butir')
                        ->hiddenLabel()
                        ->relationship('details')
                        ->orderColumn('sequence')
                        ->reorderable()
                        ->cloneable(false)
                        ->addActionLabel('Tambah Butir')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(['default' => 1, 'md' => 4])
                        ->itemLabel(fn (array $state, ?int $index): string => ($index === null ? '' : ($index + 1).'. ')
                            .(MsBastItem::query()->find($state['bast_item_id'] ?? null)?->question ?? 'Butir baru'))
                        ->schema([
                            Select::make('bast_item_id')
                                ->label('Butir')
                                ->options(fn (?int $state) => MsBastItem::query()
                                    ->where(fn ($query) => $query->where('active', true)->orWhere('id', $state))
                                    ->orderBy('code')->pluck('question', 'id'))
                                ->searchable()
                                ->required()
                                ->distinct()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->validationMessages(['distinct' => 'Satu butir hanya boleh sekali dalam satu template.'])
                                ->columnSpan(['md' => 3]),
                            Toggle::make('is_required')
                                ->label('Wajib diisi')
                                ->default(true)
                                ->inline(false),
                        ]),
                ]),
        ]);
    }
}
