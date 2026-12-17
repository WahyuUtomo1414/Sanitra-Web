<?php

namespace App\Filament\Resources\MsBastTemplates\Schemas;

use App\Enums\AutoCodePrefix;
use App\Models\MsBastItem;
use App\Models\MsProjectType;
use App\Services\Shared\GenerateCodeService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Butir BAST tidak punya menu sendiri: butir dipilih dari yang sudah ada, atau dibuat dan diubah langsung
 * dari form template lewat tombol di samping pilihan butir.
 */
class MsBastTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Template')
                ->description('Perubahan template hanya berlaku untuk BAST yang dibuat setelahnya.')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextInput::make('code')
                        ->label('Kode')
                        ->placeholder('Contoh: BAST-I')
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
                        ->options(fn (?int $state) => MsProjectType::query()
                            ->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $state))
                            ->orderBy('name')->pluck('name', 'id'))
                        ->helperText('Satu tipe boleh punya beberapa template.')
                        ->required(),
                    TextInput::make('document_title')
                        ->label('Judul Dokumen')
                        ->helperText('Tercetak di bagian atas PDF.')
                        ->default('Berita Acara Serah Terima Pekerjaan')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(['md' => 2]),
                    Toggle::make('active')
                        ->label('Aktif')
                        ->helperText('Nonaktif: tidak bisa dipilih untuk BAST baru.')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Butir Pemeriksaan')
                ->description('Butir diambil dari daftar butir bersama. Pilih butir di kolom Butir; belum ada? klik + untuk membuat butir baru. Pensil mengubah teks butir di semua template yang memakainya. Wajib dan Foto hanya berlaku untuk template ini. Urutan diubah dengan panah.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('details')
                        ->label('Butir Pemeriksaan')
                        ->hiddenLabel()
                        ->relationship('details')
                        ->orderColumn('sequence')
                        ->reorderableWithButtons()
                        ->reorderableWithDragAndDrop(false)
                        ->cloneable(false)
                        ->addActionLabel('Tambah Butir')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->table([
                            TableColumn::make('Butir')->markAsRequired(),
                            // Di layar lebar label ada di kepala kolom; di HP tabel menjadi kartu bertumpuk dan label tampil
                            // di samping toggle.
                            TableColumn::make('Wajib')->width('90px')->alignment(Alignment::Center),
                            TableColumn::make('Foto')->width('90px')->alignment(Alignment::Center),
                        ])
                        ->schema([
                            Select::make('bast_item_id')
                                ->label('Butir')
                                ->hiddenLabel()
                                ->relationship('bastItem', 'question',
                                    modifyQueryUsing: fn (Builder $query, ?int $state): Builder => $query->withoutTrashed()
                                        ->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $state))
                                        ->orderBy('code'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->distinct()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->validationMessages(['distinct' => 'Satu butir hanya boleh sekali dalam satu template.'])
                                ->createOptionForm(self::itemForm())
                                ->createOptionModalHeading('Tambah Butir Baru')
                                ->createOptionUsing(fn (array $data): int => MsBastItem::query()->create([
                                    ...$data,
                                    'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::MsBastItem),
                                    'active' => true,
                                ])->getKey())
                                ->editOptionForm(self::itemForm())
                                ->editOptionModalHeading('Ubah Butir')
                                ->placeholder('Pilih atau tambah butir'),
                            Toggle::make('is_required')
                                ->label('Wajib')
                                ->inline()
                                ->default(true),
                            Toggle::make('allow_photo')
                                ->label('Foto')
                                ->inline()
                                ->default(false),
                        ]),
                ]),
        ]);
    }

    /**
     * Isian butir untuk modal tambah/ubah. Mengubah teks butir tidak mengubah BAST yang sudah dibuat,
     * karena teks butir disalin ke BAST saat dibuat.
     *
     * @return array<int, Textarea>
     */
    private static function itemForm(): array
    {
        return [
            Textarea::make('question')
                ->label('Pertanyaan / Pernyataan')
                ->placeholder('Contoh: Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.')
                ->required()
                ->maxLength(255)
                ->rows(2),
            Textarea::make('description')
                ->label('Keterangan untuk pengisi')
                ->helperText('Tidak dicetak.')
                ->rows(2),
        ];
    }
}
