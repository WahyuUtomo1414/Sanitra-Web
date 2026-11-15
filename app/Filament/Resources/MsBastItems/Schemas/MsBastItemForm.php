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
            Section::make('Butir BAST')->columns(2)->columnSpanFull()->schema([
                TextInput::make('code')->label('Kode')->disabled()->dehydrated(false)
                    ->placeholder('Dibuat otomatis saat disimpan'),
                TextInput::make('question')->label('Pertanyaan / Pernyataan')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Keterangan')->rows(3)->columnSpanFull(),
                Toggle::make('allow_photo')->label('Boleh Unggah Foto')->default(false),
                Toggle::make('active')->label('Aktif')->default(true),
            ]),
        ]);
    }
}
