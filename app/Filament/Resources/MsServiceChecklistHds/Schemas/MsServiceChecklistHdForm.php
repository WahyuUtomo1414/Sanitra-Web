<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Schemas;

use App\Enums\ServiceChecklistSection;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MsServiceChecklistHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Grup Pekerjaan')
                ->description('Perubahan daftar pekerjaan hanya berlaku untuk Lembar Kerja Harian yang dibuat setelahnya.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('section')
                        ->label('Bagian')
                        ->options(ServiceChecklistSection::masterOptions())
                        ->required(),
                    TextInput::make('group_name')
                        ->label('Nama Grup')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('sequence')
                        ->label('Urutan dalam Bagian')
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->unique(
                            ignoreRecord: true,
                            modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                                ->where('section', $get('section'))
                                ->whereNull('deleted_at'),
                        )
                        ->validationMessages(['unique' => 'Urutan ini sudah dipakai grup lain di bagian yang sama.']),
                    Toggle::make('is_single_row')
                        ->label('Cetak satu baris')
                        ->helperText('Grup diisi langsung tanpa sub-pekerjaan (contoh: Analisa Lab). Wajib tepat satu pekerjaan.')
                        ->live()
                        ->inline(false),
                    Toggle::make('active')
                        ->label('Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->columnSpanFull(),
                ]),

            Section::make('Pekerjaan')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('details')
                        ->label('Pekerjaan')
                        ->hiddenLabel()
                        ->relationship('details')
                        ->orderColumn('sequence')
                        ->reorderable()
                        ->cloneable(false)
                        ->addActionLabel('Tambah Pekerjaan')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(['default' => 1, 'md' => 3])
                        ->itemLabel(fn (array $state, ?int $index): string => ($index === null ? '' : chr(97 + $index).'. ')
                            .(filled($state['task_name'] ?? null) ? $state['task_name'] : 'Pekerjaan baru'))
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if ($get('is_single_row') && count(is_array($value) ? $value : []) !== 1) {
                                $fail('Grup satu baris wajib memiliki tepat satu pekerjaan.');
                            }
                        })
                        ->schema([
                            TextInput::make('task_name')
                                ->label('Nama Pekerjaan')
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(['md' => 2]),
                            Toggle::make('active')
                                ->label('Aktif')
                                ->default(true)
                                ->inline(false),
                            TextInput::make('notes')
                                ->label('Petunjuk Pengisian')
                                ->placeholder('Contoh: tulis nilai pH di Keterangan')
                                ->maxLength(255)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }
}
