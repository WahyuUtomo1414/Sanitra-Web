<?php

namespace App\Filament\Resources\MsBastTemplates\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class MsBastTemplateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('code')->label('Kode'),
                    TextEntry::make('name')->label('Nama Template'),
                    TextEntry::make('projectType.name')->label('Tipe Project')->placeholder('-'),
                    TextEntry::make('document_title')->label('Judul Dokumen'),
                    TextEntry::make('description')->label('Keterangan')->placeholder('-')->columnSpanFull(),
                    IconEntry::make('active')->label('Aktif')->boolean(),
                ]),

            Section::make('Daftar Butir')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('details')
                        ->hiddenLabel()
                        ->table([
                            RepeatableEntry\TableColumn::make('No')->width('56px')->alignment(Alignment::Center),
                            RepeatableEntry\TableColumn::make('Butir Pemeriksaan'),
                            RepeatableEntry\TableColumn::make('Wajib')->width('90px')->alignment(Alignment::Center),
                            RepeatableEntry\TableColumn::make('Boleh Foto')->width('110px')->alignment(Alignment::Center),
                        ])
                        ->schema([
                            TextEntry::make('sequence')->alignment(Alignment::Center),
                            TextEntry::make('bastItem.question'),
                            IconEntry::make('is_required')->boolean()->alignment(Alignment::Center),
                            IconEntry::make('bastItem.allow_photo')->boolean()->alignment(Alignment::Center),
                        ]),
                ]),
        ]);
    }
}
