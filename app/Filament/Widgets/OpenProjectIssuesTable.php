<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\ProjectIssueStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectIssue;
use App\Services\Project\ProjectCompanyScope;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * PPIC dan Teknis: kendala project yang masih terbuka, paling lama di atas.
 */
class OpenProjectIssuesTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([RoleName::Ppic->value, RoleName::Teknis->value]) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Kendala Terbuka')
            ->query(fn (): Builder => ProjectCompanyScope::apply(TransProjectIssue::query(), 'project')
                ->whereRelation('status', 'code', ProjectIssueStatus::Open->value)
                ->with(['project', 'stage']))
            ->defaultSort('issue_date')
            ->columns([
                TextColumn::make('project.code')->label('Project'),
                TextColumn::make('issue_date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('open_days')->label('Terbuka')
                    ->state(fn (TransProjectIssue $record): string => (int) $record->issue_date->diffInDays(today()).' hari'),
                TextColumn::make('stage.work_name')->label('Tahap Terkait')->placeholder('—'),
                TextColumn::make('description')->label('Uraian')->limit(60)->wrap(),
            ])
            ->recordUrl(fn (TransProjectIssue $record): string => TransProjectHdResource::getUrl('view', ['record' => $record->project_hd_id]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada kendala terbuka');
    }
}
