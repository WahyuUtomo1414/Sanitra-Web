<?php

namespace App\Filament\Resources\TransBasts\Tables;

use App\Enums\BastKind;
use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Models\TransBast;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransBastsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('transaction_date', 'desc')->columns([
            TextColumn::make('code')->label('Nomor BAST')->searchable()->sortable(),
            TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
            TextColumn::make('reference.code')->label('Project')
                ->formatStateUsing(fn (string $state, TransBast $record): string => $state.' · '.$record->reference?->project_name),
            TextColumn::make('kind')->label('Jenis')->badge(),
            TextColumn::make('work_name')->label('Nama Pekerjaan')->searchable()->limit(50),
            TextColumn::make('client.name')->label('Klien')->searchable(),
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                ->color(fn (string $state): string => BastStatus::from($state)->color()),
        ])->filters([
            SelectFilter::make('status_id')->label('Status')->relationship('status', 'name',
                modifyQueryUsing: fn (Builder $query) => $query->where('type', BastStatus::type()->value)),
            SelectFilter::make('kind')->label('Jenis')->options(BastKind::options())
                ->query(fn (Builder $query, array $data): Builder => match (BastKind::tryFrom((string) ($data['value'] ?? ''))) {
                    BastKind::Inspection => $query->whereNotNull('template_id'),
                    BastKind::Direct => $query->whereNull('template_id'),
                    null => $query,
                }),
            Filter::make('transaction_date')->label('Rentang Tanggal')->schema([
                DatePicker::make('from')->label('Dari'),
                DatePicker::make('until')->label('Sampai'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '<=', $date))),
        ])->recordActions([
            ViewAction::make(),
            // B-06: BAST hanya dapat diubah saat Draft; samakan dengan halaman View dan URL edit (TransBastResource::canEdit).
            EditAction::make()->visible(fn (TransBast $record): bool => TransBastResource::canEdit($record)),
        ]);
    }
}
