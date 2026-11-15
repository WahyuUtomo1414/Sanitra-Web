<?php

namespace App\Filament\Resources\MsBastTemplates\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsBastTemplateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template BAST')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('code')->label('Kode'),
                TextEntry::make('name')->label('Nama Template'),
                TextEntry::make('projectType.name')->label('Tipe Project')->placeholder('Semua'),
                TextEntry::make('document_title')->label('Judul Dokumen'),
                TextEntry::make('description')->label('Keterangan')->placeholder('—')->columnSpanFull(),
                IconEntry::make('active')->label('Aktif')->boolean(),
            ]),
        ]);
    }
}
