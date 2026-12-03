<?php

namespace App\Filament\Resources\MsEmployees\Schemas;

use App\Enums\EmployeePosition;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsEmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->columnSpanFull()
                        ->label('Kode')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Akan di-generate otomatis saat disimpan'),

                    TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->maxLength(128),

                    Select::make('position')
                        ->label('Jabatan')
                        ->options(EmployeePosition::options())
                        ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                            'Operasional' => EmployeePosition::Teknis->value,
                            'Penjualan' => EmployeePosition::Marketing->value,
                            default => $state,
                        })
                        ->required(),

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->rule('email:filter')
                        ->required()
                        ->maxLength(128),

                    TextInput::make('phone')
                        ->label('Telepon')
                        ->tel()
                        ->startsWith(['0', '+'])
                        ->validationMessages(['starts_with' => 'Nomor telepon harus diawali 0 atau + (contoh 081234567890 atau +6281234567890).'])
                        ->required()
                        ->minLength(8)
                        ->maxLength(18),
                ]),

            Section::make('Relasi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->label('Perusahaan')
                        // Hanya perusahaan aktif; perusahaan yang sudah terpilih tetap tampil walau nonaktif.
                        ->options(fn (?MsEmployee $record) => MsCompany::query()
                            ->where(fn ($query) => $query->where('active', true)->when($record?->company_id, fn ($query, $companyId) => $query->orWhereKey($companyId)))
                            ->orderBy('name')->pluck('name', 'id'))
                        ->default(fn (): ?int => MsCompany::query()->whereKey(1)->value('id'))
                        ->searchable()
                        ->preload()
                        ->required(),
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
