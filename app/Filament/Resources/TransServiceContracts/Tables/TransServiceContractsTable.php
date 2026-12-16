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
use Illuminate\Support\Number;

class TransServiceContractsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                // Nomor dan lokasi satu kolom: di HP cukup kolom ini dan Status agar tombol aksi tidak terdorong keluar layar.
                TextColumn::make('code')->label('Kontrak / Lokasi')->sortable()->wrap()
                    ->description(fn (TransServiceContract $record): string => (string) str($record->location)->limit(40))
                    ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(fn (Builder $contract): Builder => $contract->where('code', 'like', "%{$search}%")->orWhere('location', 'like', "%{$search}%"))),
                TextColumn::make('project.client.name')->label('Klien')->searchable()->limit(30)->wrap()->visibleFrom('lg'),
                TextColumn::make('service_type')->label('Jenis Layanan')->badge()->visibleFrom('xl')
                    ->formatStateUsing(fn (ServiceType $state): string => $state->label()),
                TextColumn::make('start_date')->label('Pelaksanaan')
                    ->formatStateUsing(fn (TransServiceContract $record): string => $record->start_date->translatedFormat('M Y').' – '.$record->end_date->translatedFormat('M Y'))->visibleFrom('xl'),
                TextColumn::make('project.progress_percentage')->label('Progres')
                    ->formatStateUsing(fn ($state, $record): string => Number::format((float) ($record->project?->displayProgress() ?? $state), maxPrecision: 2, locale: 'id').'%')->visibleFrom('md'),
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
                // Ikon saja (tooltip dan label pembaca layar tetap ada) agar muat di HP 375px; baris juga bisa diklik.
                ViewAction::make()->iconButton()->tooltip('Lihat'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
            ]);
    }
}
