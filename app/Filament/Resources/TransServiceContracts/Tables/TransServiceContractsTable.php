<?php

namespace App\Filament\Resources\TransServiceContracts\Tables;

use App\Enums\ServiceType;
use App\Enums\Status\ServiceContractStatus;
use App\Models\TransServiceContract;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransServiceContractsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('code')->label('Nomor Kontrak')->searchable()->sortable(),
                TextColumn::make('project.client.name')->label('Klien')->searchable(),
                TextColumn::make('location')->label('Lokasi')->searchable()->limit(40),
                TextColumn::make('service_type')->label('Jenis Layanan')->badge()
                    ->formatStateUsing(fn (ServiceType $state): string => $state->label()),
                TextColumn::make('start_date')->label('Pelaksanaan')
                    ->formatStateUsing(fn (TransServiceContract $record): string => $record->start_date->translatedFormat('M Y').' – '.$record->end_date->translatedFormat('M Y')),
                TextColumn::make('project.progress_percentage')->label('Progres')->suffix('%'),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ServiceContractStatus::from($state)->label())
                    ->color(fn (string $state): string => ServiceContractStatus::from($state)->color()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(ServiceContractStatus::cases())->mapWithKeys(fn (ServiceContractStatus $status): array => [$status->value => $status->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                        : $query->whereHas('status', fn (Builder $status) => $status->where('code', $data['value']))),
                SelectFilter::make('service_type')->label('Jenis Layanan')->options(ServiceType::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
