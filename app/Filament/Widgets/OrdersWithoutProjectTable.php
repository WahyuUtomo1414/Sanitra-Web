<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\OrderStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Models\TransSalesOrderHd;
use App\Support\Formatting\IndonesianMoneyFormatter;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * PPIC: Sales Order Berjalan yang belum dibuatkan project.
 */
class OrdersWithoutProjectTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Ppic->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Sales Order Belum Punya Project')
            ->query(fn (): Builder => TransSalesOrderHd::query()
                ->whereRelation('status', 'code', OrderStatus::Open->value)
                ->doesntHave('project')
                ->with(['client', 'projectType']))
            ->defaultSort('transaction_date')
            ->columns([
                TextColumn::make('code')->label('Sales Order'),
                TextColumn::make('client.name')->label('Klien'),
                TextColumn::make('projectType.display_name')->label('Tipe Project'),
                TextColumn::make('transaction_date')->label('Tanggal SO')->date('d M Y'),
                TextColumn::make('grand_total')->label('Nilai')
                    ->formatStateUsing(fn (int|float|string|null $state): string => IndonesianMoneyFormatter::formatRupiah($state)),
            ])
            ->recordUrl(fn (TransSalesOrderHd $record): string => TransSalesOrderHdResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('createProject')->label('Buat Project')->icon('heroicon-o-plus')
                    ->visible(fn (): bool => Gate::allows('Create:TransProjectHd'))
                    ->url(fn (TransSalesOrderHd $record): string => TransProjectHdResource::getUrl('create', ['order' => $record->getKey()])),
            ])
            ->paginated([5])
            ->emptyStateHeading('Semua Sales Order berjalan sudah punya project');
    }
}
