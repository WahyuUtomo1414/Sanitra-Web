<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectPlanningHd;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * PPIC: planning project Konstruksi yang masih Draft. Tahap pelaksanaan baru ada setelah difinalisasi.
 */
class DraftPlanningsTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Ppic->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Planning Belum Difinalisasi')
            ->description('Project Konstruksi baru punya tahap pelaksanaan setelah planning difinalisasi.')
            ->query(fn (): Builder => TransProjectPlanningHd::query()
                ->whereRelation('status', 'code', PlanningStatus::Draft->value)
                ->whereHas('project.status', fn (Builder $query): Builder => $query
                    ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))
                ->with(['project.client']))
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('project.code')->label('Project'),
                TextColumn::make('project.project_name')->label('Nama Project'),
                TextColumn::make('project.client.name')->label('Klien'),
                TextColumn::make('project.start_date')->label('Mulai')->date('d M Y'),
                TextColumn::make('created_at')->label('Planning Dibuat')->date('d M Y'),
            ])
            ->recordUrl(fn (TransProjectPlanningHd $record): string => TransProjectHdResource::getUrl('planning', ['record' => $record->project_hd_id]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada planning yang menunggu finalisasi');
    }
}
