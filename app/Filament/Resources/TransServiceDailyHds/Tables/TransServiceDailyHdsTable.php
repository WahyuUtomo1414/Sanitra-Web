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
                // Lokasi di bawah tanggal agar tetap terlihat di HP tanpa mendorong tombol Lihat keluar layar.
                TextColumn::make('report_date')->label('Tanggal / Lokasi')->date('d M Y')->sortable()->wrap()
                    ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                    ->description(fn (TransServiceDailyHd $record): string => (string) str($record->contract?->location)->limit(30))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('contract', fn (Builder $contract): Builder => $contract->where('location', 'like', "%{$search}%"))),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (TransServiceDailyHd $record): string => $record->statusLabel())
                    ->color(fn (TransServiceDailyHd $record): string => $record->statusColor()),
                TextColumn::make('contract.project.client.name')->label('Klien')->limit(30)->wrap()->visibleFrom('xl'),
                TextColumn::make('operator.name')->label('Operator')->searchable()->wrap()->visibleFrom('lg'),
                TextColumn::make('issues')->label('Kurang/Rusak')->visibleFrom('md')
                    ->state(fn (TransServiceDailyHd $record): int => $record->details()
                        ->whereIn('condition', [ServiceCondition::Kurang->value, ServiceCondition::Rusak->value])->count()),
                TextColumn::make('reviewer')->label('Diperiksa Oleh')->placeholder('-')->wrap()->visibleFrom('xl')
                    // LKH Ditolak menampilkan Supervisor yang menolak.
                    ->state(fn (TransServiceDailyHd $record): ?string => $record->statusEnum() === ServiceDailyStatus::Rejected
                        ? $record->rejectedBy?->name
                        : $record->verifiedBy?->name),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(ServiceDailyStatus::cases())->mapWithKeys(fn (ServiceDailyStatus $status): array => [$status->value => $status->label()])->put('unfilled', TransServiceDailyHd::UNFILLED_LABEL)->all())
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'unfilled' => $query->unfilled(),
                        default => $query->filled()->whereRelation('status', 'code', $data['value']),
                    }),
                SelectFilter::make('contract_id')->label('Kontrak')
                    ->options(fn (): array => TransServiceContract::query()->orderByDesc('id')->pluck('code', 'id')->all()),
            ])
            ->recordActions([
                // Ikon saja (label tetap terbaca pembaca layar dan tooltip) agar muat di HP 375px; baris juga bisa diklik.
                ViewAction::make()->iconButton()->tooltip('Lihat'),
            ]);
    }
}
