<?php

namespace App\Filament\Resources\MsTermHds\Schemas;

use App\Enums\ProjectCategory;
use App\Support\Terms\TermPercentage;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsTermHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('code')
                        ->label('Kode'),
                    TextEntry::make('name')
                        ->label('Nama'),
                    TextEntry::make('category')
                        ->label('Alur Kerja')
                        ->formatStateUsing(fn (?ProjectCategory $state): string => $state?->label() ?? 'Semua alur kerja')
                        ->placeholder('Semua alur kerja'),
                    IconEntry::make('active')
                        ->label('Aktif')
                        ->boolean(),
                    TextEntry::make('notes')
                        ->label('Catatan')
                        ->placeholder('-')
                        ->columnSpanFull(),
                ]),

            Section::make('Baris Termin')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('details')
                        ->label('Baris Termin')
                        ->hiddenLabel()
                        ->table([
                            RepeatableEntry\TableColumn::make('Urutan'),
                            RepeatableEntry\TableColumn::make('Nama Termin'),
                            RepeatableEntry\TableColumn::make('Persentase'),
                            RepeatableEntry\TableColumn::make('Threshold Progres'),
                            RepeatableEntry\TableColumn::make('Retensi'),
                            RepeatableEntry\TableColumn::make('Catatan'),
                        ])
                        ->schema([
                            TextEntry::make('sequence'),
                            TextEntry::make('term_name'),
                            TextEntry::make('percentage')->formatStateUsing(fn ($state): string => TermPercentage::format($state)),
                            TextEntry::make('progress_threshold')->suffix('%'),
                            IconEntry::make('is_retention')->boolean()->trueColor('warning')->falseIcon('heroicon-o-minus')->falseColor('gray'),
                            TextEntry::make('notes')->placeholder('-'),
                        ]),
                ]),

            Section::make('Audit Data')
                ->columnSpanFull()
                ->columns(2)
                ->collapsible()
                ->schema([
                    TextEntry::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->placeholder('-'),
                    TextEntry::make('created_at')
                        ->label('Dibuat Pada')
                        ->dateTime('d M Y H:i'),
                    TextEntry::make('updatedBy.name')
                        ->label('Diubah Oleh')
                        ->placeholder('-'),
                    TextEntry::make('updated_at')
                        ->label('Diubah Pada')
                        ->dateTime('d M Y H:i')
                        ->placeholder('-'),
                    TextEntry::make('deletedBy.name')
                        ->label('Dihapus Oleh')
                        ->placeholder('-')
                        ->visible(fn ($record) => $record?->deleted_at),
                    TextEntry::make('deleted_at')
                        ->label('Dihapus Pada')
                        ->dateTime('d M Y H:i')
                        ->visible(fn ($record) => $record?->deleted_at),
                ]),
        ]);
    }
}
