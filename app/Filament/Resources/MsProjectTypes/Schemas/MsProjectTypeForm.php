<?php

namespace App\Filament\Resources\MsProjectTypes\Schemas;

use App\Enums\ProjectCategory;
use App\Models\MsCompany;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
                        ->maxLength(128),

                    Select::make('category')
                        ->label('Kategori')
                        ->options(ProjectCategory::options())
                        ->helperText('Menentukan alur project: Konsultan memakai status tahap, Konstruksi memakai centang tahap.')
                        ->required(),
                ]),

            Section::make('Relasi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->label('Perusahaan')
                        ->options(fn () => MsCompany::query()->orderBy('name')->pluck('name', 'id'))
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
