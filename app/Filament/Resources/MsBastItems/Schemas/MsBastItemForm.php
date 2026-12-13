<?php

namespace App\Filament\Resources\MsBastItems\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsBastItemForm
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
                        ->placeholder('Dibuat otomatis saat disimpan'),

                    Textarea::make('question')
                        ->label('Pertanyaan / Pernyataan')
                        ->helperText('Teks yang tampil di dokumen BAST, misalnya "Seluruh pekerjaan telah selesai sesuai lingkup".')
                        ->required()
                        ->maxLength(255)
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->helperText('Penjelasan untuk pengisi. Tidak dicetak.')
                        ->nullable()
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('allow_photo')
                        ->label('Boleh unggah foto')
                        ->inline(false),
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
