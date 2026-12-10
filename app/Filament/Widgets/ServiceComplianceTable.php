<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceContract;
use App\Services\Project\ProjectCompanyScope;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Teknis dan Supervisor (SRS 3.8 Pantau Kepatuhan Jadwal, 3.13): per kontrak Support Service aktif, hari layanan
 * sampai kemarin yang tidak diisi (termasuk Draft yang tidak dikirim), LKH Draft hari ini, dan LKH yang menunggu verifikasi.
 */
class ServiceComplianceTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([RoleName::Teknis->value, RoleName::Supervisor->value]) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Kepatuhan LKH Support Service')
            ->description('Hari layanan sampai kemarin yang LKH-nya tidak diisi atau tidak dikirim, dan LKH yang belum selesai diproses.')
            ->query(fn (): Builder => ProjectCompanyScope::apply(TransServiceContract::query(), 'project')
                ->whereRelation('status', 'code', ServiceContractStatus::Active->value)
                ->with(['project.client', 'project.status'])
                ->withCount([
                    'dailyReports as draft_count' => fn (Builder $query) => $query->filled()->whereRelation('status', 'code', ServiceDailyStatus::Draft->value),
                    'dailyReports as submitted_count' => fn (Builder $query) => $query->whereRelation('status', 'code', ServiceDailyStatus::Submitted->value),
                ]))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kontrak'),
                TextColumn::make('project.client.name')->label('Klien')->wrap(),
                TextColumn::make('location')->label('Lokasi')->limit(40)->wrap(),
                TextColumn::make('missing_days')->label('Hari tanpa LKH')
                    ->state(function (TransServiceContract $record): string {
                        if ($record->project?->status?->code === ProjectStatus::Blocked->value) {
                            return 'Ditangguhkan';
                        }

                        $missing = $record->serviceDaysWithoutReport(today()->subDay());

                        return $missing->isEmpty()
                            ? 'Lengkap'
                            : $missing->count().' hari ('.$missing->take(3)->map(fn (string $date): string => date('d/m', strtotime($date)))->implode(', ').($missing->count() > 3 ? ', …' : '').')';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Lengkap' => 'success',
                        'Ditangguhkan' => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('draft_count')->label('Draft hari ini')->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('submitted_count')->label('Menunggu verifikasi')->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray'),
            ])
            ->recordUrl(fn (TransServiceContract $record): string => TransServiceContractResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada kontrak Support Service aktif');
    }
}
