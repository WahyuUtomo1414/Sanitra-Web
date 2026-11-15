<?php

namespace App\Filament\Resources\MsBastItems\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsBastItemInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Butir BAST')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('code')->label('Kode'),
                TextEntry::make('question')->label('Pertanyaan / Pernyataan')->columnSpanFull(),
                TextEntry::make('description')->label('Keterangan')->placeholder('—')->columnSpanFull(),
                IconEntry::make('allow_photo')->label('Boleh Unggah Foto')->boolean(),
                IconEntry::make('active')->label('Aktif')->boolean(),
            ]),
        ]);
    }
}
