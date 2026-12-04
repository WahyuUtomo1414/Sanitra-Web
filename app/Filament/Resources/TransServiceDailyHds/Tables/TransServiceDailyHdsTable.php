<?php

namespace App\Filament\Resources\TransServiceDailyHds\Tables;

use App\Enums\ServiceCondition;
use App\Enums\Status\ServiceDailyStatus;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransServiceDailyHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('report_date', 'desc')
            ->columns([
                TextColumn::make('report_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ServiceDailyStatus::from($state)->label())
                    ->color(fn (string $state): string => ServiceDailyStatus::from($state)->color()),
                TextColumn::make('contract.location')->label('Lokasi')->searchable()->limit(35)->visibleFrom('md'),
                TextColumn::make('contract.project.client.name')->label('Klien')->visibleFrom('md'),
                TextColumn::make('operator.name')->label('Operator')->searchable()->visibleFrom('md'),
                TextColumn::make('issues')->label('Kurang/Rusak')->visibleFrom('md')
                    ->state(fn (TransServiceDailyHd $record): int => $record->details()
                        ->whereIn('condition', [ServiceCondition::Kurang->value, ServiceCondition::Rusak->value])->count()),
                TextColumn::make('reviewer')->label('Diperiksa Oleh')->placeholder('-')->visibleFrom('md')
                    // LKH Ditolak menampilkan Supervisor yang menolak.
                    ->state(fn (TransServiceDailyHd $record): ?string => $record->statusEnum() === ServiceDailyStatus::Rejected
                        ? $record->rejectedBy?->name
                        : $record->verifiedBy?->name),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(ServiceDailyStatus::cases())->mapWithKeys(fn (ServiceDailyStatus $status): array => [$status->value => $status->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                        : $query->whereHas('status', fn (Builder $status) => $status->where('code', $data['value']))),
                SelectFilter::make('contract_id')->label('Kontrak')
                    ->options(fn (): array => TransServiceContract::query()->orderByDesc('id')->pluck('code', 'id')->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
