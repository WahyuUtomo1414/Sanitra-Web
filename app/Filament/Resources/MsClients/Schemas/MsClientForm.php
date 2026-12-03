<?php

namespace App\Filament\Resources\MsClients\Schemas;

use App\Models\MsEmployee;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MsClientForm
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
                        ->label('Nama Klien')
                        ->required()
                        ->maxLength(128)
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'))
                        ->validationMessages(['unique' => 'Sudah ada klien dengan nama ini.']),

                    TextInput::make('email')
                        ->label('Email Umum')
                        ->email()
                        ->rule('email:filter')
                        ->required()
                        ->maxLength(128),

                    TextInput::make('phone')
                        ->label('Telepon Umum')
                        ->tel()
                        ->startsWith(['0', '+'])
                        ->validationMessages(['starts_with' => 'Nomor telepon harus diawali 0 atau + (contoh 081234567890 atau +6281234567890).'])
                        ->required()
                        ->minLength(8)
                        ->maxLength(18),

                    Textarea::make('address')
                        ->columnSpanFull()
                        ->label('Alamat')
                        ->required()
                        ->rows(2)
                        ->maxLength(255),

                    Textarea::make('description')
                        ->columnSpanFull()
                        ->label('Deskripsi')
                        ->nullable()
                        ->rows(3),
                ]),

            Section::make('Relasi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('pic_employee_id')
                        ->label('PIC Internal')
                        ->options(fn () => MsEmployee::query()->orderBy('name')->pluck('name', 'id'))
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
