<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\InvoiceStatus;
use App\Filament\Resources\TransSalesInvoiceHds\TransSalesInvoiceHdResource;
use App\Models\TransSalesInvoiceHd;
use App\Support\Formatting\IndonesianMoneyFormatter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finance: invoice Belum Dibayar yang sudah lewat jatuh tempo, paling lama di atas.
 */
class OverdueInvoicesTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Finance->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Invoice Lewat Jatuh Tempo')
            ->query(fn (): Builder => TransSalesInvoiceHd::query()
                ->whereRelation('status', 'code', InvoiceStatus::Unpaid->value)
                ->whereDate('due_date', '<', today())
                ->with('client'))
            ->defaultSort('due_date')
            ->columns([
                TextColumn::make('code')->label('Nomor'),
                TextColumn::make('client.name')->label('Klien'),
                TextColumn::make('due_date')->label('Jatuh Tempo')->date('d M Y')->color('danger'),
                TextColumn::make('days_overdue')->label('Terlambat')
                    ->state(fn (TransSalesInvoiceHd $record): string => (int) $record->due_date->diffInDays(today()).' hari'),
                TextColumn::make('grand_total')->label('Nilai')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
            ])
            ->recordUrl(fn (TransSalesInvoiceHd $record): string => TransSalesInvoiceHdResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada invoice yang lewat jatuh tempo');
    }
}
