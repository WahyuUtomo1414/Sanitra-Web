<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Schemas;

use App\Enums\ServiceChecklistSection;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsServiceChecklistHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Grup Pekerjaan')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('section')
                        ->label('Bagian')
                        ->formatStateUsing(fn (ServiceChecklistSection $state): string => $state->value.'. '.$state->label()),
                    TextEntry::make('group_name')->label('Nama Grup'),
                    TextEntry::make('sequence')->label('Urutan dalam Bagian'),
                    IconEntry::make('is_single_row')->label('Cetak satu baris')->boolean(),
                    IconEntry::make('active')->label('Aktif')->boolean(),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),

            Section::make('Pekerjaan')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('details')
                        ->label('Pekerjaan')
                        ->hiddenLabel()
                        ->table([
                            RepeatableEntry\TableColumn::make('Urutan'),
                            RepeatableEntry\TableColumn::make('Nama Pekerjaan'),
                            RepeatableEntry\TableColumn::make('Petunjuk'),
                            RepeatableEntry\TableColumn::make('Aktif'),
                        ])
                        ->schema([
                            TextEntry::make('sequence'),
                            TextEntry::make('task_name'),
                            TextEntry::make('notes')->placeholder('-'),
                            IconEntry::make('active')->boolean(),
                        ]),
                ]),
        ]);
    }
}
