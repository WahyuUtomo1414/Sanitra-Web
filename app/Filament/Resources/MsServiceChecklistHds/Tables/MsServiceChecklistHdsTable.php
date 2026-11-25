<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Tables;

use App\Enums\ServiceChecklistSection;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class MsServiceChecklistHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderBy('section')->orderBy('sequence'))
            ->columns([
                TextColumn::make('section')
                    ->label('Bagian')
                    ->badge()
                    ->formatStateUsing(fn (ServiceChecklistSection $state): string => $state->value.'. '.$state->label()),
                TextColumn::make('sequence')->label('Urutan'),
                TextColumn::make('group_name')->label('Grup')->searchable(),
                TextColumn::make('details_count')->label('Jumlah Pekerjaan'),
                IconColumn::make('is_single_row')->label('Satu Baris')->boolean(),
                IconColumn::make('active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('section')->label('Bagian')->options(ServiceChecklistSection::masterOptions()),
                TernaryFilter::make('active')->label('Status Aktif'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }
}
