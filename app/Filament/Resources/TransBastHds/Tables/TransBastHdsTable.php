<?php

namespace App\Filament\Resources\TransBastHds\Tables;

use App\Enums\Status\BastStatus;
use App\Models\TransBastHd;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransBastHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('transaction_date', 'desc')->columns([
            TextColumn::make('code')->label('Nomor BAST')->searchable()->sortable(),
            TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
            TextColumn::make('reference.code')->label('Project')
                ->formatStateUsing(fn (string $state, TransBastHd $record): string => $state.' · '.$record->reference?->project_name),
            TextColumn::make('client.name')->label('Klien')->searchable(),
            TextColumn::make('template.name')->label('Template'),
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                ->color(fn (string $state): string => BastStatus::from($state)->color()),
        ])->filters([
            SelectFilter::make('status_id')->label('Status')->relationship('status', 'name',
                modifyQueryUsing: fn (Builder $query) => $query->where('type', BastStatus::type()->value)),
            SelectFilter::make('template_id')->label('Template')->relationship('template', 'name')->searchable(),
            Filter::make('transaction_date')->label('Rentang Tanggal')->schema([
                DatePicker::make('from')->label('Dari'),
                DatePicker::make('until')->label('Sampai'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '<=', $date))),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
