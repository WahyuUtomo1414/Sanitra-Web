<?php

namespace App\Filament\Resources\MsTermHds\Schemas;

use App\Enums\ProjectCategory;
use App\Services\Quotation\TermScheduleRules;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MsTermHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Akan di-generate otomatis saat disimpan'),

                    TextInput::make('name')
                        ->label('Nama Template')
                        ->required()
                        ->maxLength(128),

                    Select::make('category')
                        ->label('Alur Kerja')
                        ->options(ProjectCategory::options())
                        ->live()
                        ->placeholder('Semua alur kerja')
                        ->helperText('Template hanya muncul di quotation dengan alur kerja tipe project yang sama. Kosongkan bila berlaku untuk semua.'),

                    Toggle::make('active')
                        ->label('Aktif')
                        ->default(true)
                        ->inline(false),

                    Textarea::make('notes')
                        ->label('Catatan')
                        ->columnSpanFull(),
                ]),

            Section::make('Baris Termin')
                ->description('Total persentase 100% (boleh 2 desimal). Threshold progres tidak boleh sama antartermin dan termin retensi wajib threshold 100%. Support Service: minimal 12 termin bulanan, threshold diabaikan.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('details')
                        ->label('Baris Termin')
                        ->hiddenLabel()
                        ->relationship('details')
                        ->orderColumn('sequence')
                        ->reorderable()
                        ->cloneable(false)
                        ->addActionLabel('Tambah Termin')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(['default' => 1, 'md' => 4])
                        ->itemLabel(fn (array $state, ?int $index): string => sprintf(
                            '%s%s — %s%%',
                            $index === null ? '' : ($index + 1).'. ',
                            filled($state['term_name'] ?? null) ? $state['term_name'] : 'Termin baru',
                            $state['percentage'] ?? 0,
                        ))
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            $isMonthly = $get('category') === ProjectCategory::SupportService->value;
                            $error = app(TermScheduleRules::class)->firstError(is_array($value) ? $value : [], $isMonthly);

                            if ($error !== null) {
                                $fail($error);
                            }
                        })
                        ->schema([
                            TextInput::make('term_name')
                                ->label('Nama Termin')
                                ->required()
                                ->maxLength(128),
                            TextInput::make('percentage')
                                ->label('Persentase')
                                ->numeric()
                                ->step(0.01)
                                ->rule('decimal:0,2')
                                ->minValue(0.01)
                                ->maxValue(100)
                                ->required()
                                ->suffix('%'),
                            TextInput::make('progress_threshold')
                                ->label('Threshold Progres')
                                ->integer()
                                ->minValue(0)
                                ->maxValue(100)
                                ->required()
                                ->suffix('%')
                                ->helperText('0 = bisa ditagih saat project dimulai.'),
                            Toggle::make('is_retention')
                                ->label('Retensi')
                                ->inline(false),
                            Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(2)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }
}
