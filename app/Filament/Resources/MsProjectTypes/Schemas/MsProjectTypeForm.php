<?php

namespace App\Filament\Resources\MsProjectTypes\Schemas;

use App\Enums\ProjectCategory;
use App\Models\MsCompany;
use App\Models\MsProjectType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MsProjectTypeForm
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
                        ->label('Nama Tipe Project')
                        ->required()
                        ->maxLength(128)
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'))
                        ->validationMessages(['unique' => 'Sudah ada tipe project dengan nama ini.']),

                    Select::make('category')
                        ->label('Alur Kerja')
                        ->options(ProjectCategory::options())
                        ->helperText(fn (?MsProjectType $record): string => $record?->isCategoryLocked()
                            ? 'Terkunci karena tipe sudah dipakai quotation atau project.'
                            : 'Menentukan cara tahap dijalankan: Konsultan = ubah status, Konstruksi = centang, Support Service = tanpa tahap (progres dari periode layanan yang ditutup). Tidak dapat diubah setelah tipe dipakai.')
                        ->disabled(fn (?MsProjectType $record): bool => (bool) $record?->isCategoryLocked())
                        ->required(),
                ]),

            Section::make('Relasi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->label('Perusahaan')
                        // Hanya perusahaan aktif; perusahaan yang sudah terpilih tetap tampil walau nonaktif.
                        ->options(fn (?MsProjectType $record) => MsCompany::query()
                            ->where(fn ($query) => $query->where('active', true)->when($record?->company_id, fn ($query, $companyId) => $query->orWhereKey($companyId)))
                            ->orderBy('name')->pluck('name', 'id'))
                        ->default(fn (): ?int => MsCompany::query()->whereKey(1)->value('id'))
                        ->searchable()
                        ->preload()
                        ->nullable(),
                ]),

            Section::make('Status')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Toggle::make('active')
                        ->label('Aktif')
                        ->default(true),
                ]),
        ]);
    }
}
