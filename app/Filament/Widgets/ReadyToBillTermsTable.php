<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\TermStatus;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Models\TransSalesTerm;
use App\Support\Formatting\IndonesianMoneyFormatter;
use App\Support\Terms\TermPercentage;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finance: termin yang sudah Siap Ditagih. Klik baris membuka Sales Order (tempat Buat Invoice).
 */
class ReadyToBillTermsTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Finance->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Termin Siap Ditagih')
            ->description('Klik baris untuk membuka Sales Order lalu Buat Invoice.')
            ->query(fn (): Builder => TransSalesTerm::query()
                ->whereRelation('status', 'code', TermStatus::ReadyToBill->value)
                ->whereNotNull('order_hd_id')
                ->with(['order.client']))
            ->defaultSort('updated_at')
            ->columns([
                TextColumn::make('order.code')->label('Sales Order'),
                TextColumn::make('order.client.name')->label('Klien'),
                TextColumn::make('term_name')->label('Termin'),
                TextColumn::make('percentage')->label('Persentase')->formatStateUsing(fn ($state): string => TermPercentage::format($state)),
                TextColumn::make('amount')->label('Nilai')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
                TextColumn::make('updated_at')->label('Siap Sejak')->date('d M Y'),
            ])
            ->recordUrl(fn (TransSalesTerm $record): string => TransSalesOrderHdResource::getUrl('view', ['record' => $record->order_hd_id]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada termin yang siap ditagih');
    }
}
