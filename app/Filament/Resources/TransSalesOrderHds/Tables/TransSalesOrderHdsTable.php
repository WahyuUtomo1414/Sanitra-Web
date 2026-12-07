<?php

namespace App\Filament\Resources\TransSalesOrderHds\Tables;

use App\Enums\Status\OrderCloseReason;
use App\Enums\Status\OrderStatus;
use App\Models\TransSalesOrderHd;
use App\Support\Formatting\IndonesianMoneyFormatter;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransSalesOrderHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['terms.status', 'status']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('quotation.code')->label('Quotation')->searchable(),
                TextColumn::make('client.name')->label('Klien')->searchable(),
                TextColumn::make('projectType.display_name')->label('Tipe Proyek')->toggleable(),
                TextColumn::make('grand_total')->label('Grand Total')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state))
                    ->sortable(),
                TextColumn::make('status.name')->label('Status Order')->badge()
                    ->formatStateUsing(fn ($state, TransSalesOrderHd $record): string => $record->statusLabel())
                    ->color(fn (TransSalesOrderHd $record): string => $record->statusColor()),
                TextColumn::make('payment_summary')->label('Status Bayar')
                    ->state(fn (TransSalesOrderHd $record): string => $record->paymentSummary()),
                TextColumn::make('createdBy.name')->label('Dibuat Oleh')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedBy.name')->label('Diubah Oleh')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('order_state')->label('Status Order')
                    ->options([
                        OrderStatus::Open->value => OrderStatus::Open->label(),
                        OrderCloseReason::Completed->value => OrderCloseReason::Completed->label(),
                        OrderCloseReason::Manual->value => OrderCloseReason::Manual->label(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        OrderStatus::Open->value => $query->whereRelation('status', 'code', OrderStatus::Open->value),
                        OrderCloseReason::Completed->value => $query->whereRelation('status', 'code', OrderStatus::Closed->value)
                            ->where(fn (Builder $query): Builder => $query->whereNull('close_reason')->orWhere('close_reason', OrderCloseReason::Completed->value)),
                        OrderCloseReason::Manual->value => $query->whereRelation('status', 'code', OrderStatus::Closed->value)
                            ->where('close_reason', OrderCloseReason::Manual->value),
                        default => $query,
                    }),
                SelectFilter::make('client_id')->label('Klien')->relationship('client', 'name')->searchable(),
                SelectFilter::make('company_id')->label('Perusahaan')->relationship('company', 'legal_name')->searchable(),
                Filter::make('transaction_date')->label('Rentang Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('transaction_date', '<=', $date))),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->label('Ubah Catatan'),
            ]);
    }
}
