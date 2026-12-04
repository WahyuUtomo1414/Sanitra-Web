<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\QuotationStatus;
use App\Filament\Resources\TransSalesQuotationHds\TransSalesQuotationHdResource;
use App\Models\TransSalesQuotationHd;
use App\Support\Formatting\IndonesianMoneyFormatter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Marketing: quotation berstatus Dikirim yang belum disetujui atau ditolak, paling lama di atas.
 */
class PendingQuotationsTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Marketing->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Quotation Menunggu Respons Klien')
            ->query(fn (): Builder => TransSalesQuotationHd::query()
                ->whereRelation('status', 'code', QuotationStatus::Sent->value)
                ->with('client'))
            ->defaultSort('transaction_date')
            ->columns([
                TextColumn::make('code')->label('Nomor'),
                TextColumn::make('client.name')->label('Klien'),
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('waiting_days')->label('Menunggu')
                    ->state(fn (TransSalesQuotationHd $record): string => (int) $record->transaction_date->diffInDays(today()).' hari'),
                TextColumn::make('grand_total')->label('Nilai')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
            ])
            ->recordUrl(fn (TransSalesQuotationHd $record): string => TransSalesQuotationHdResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada quotation yang menunggu respons');
    }
}
