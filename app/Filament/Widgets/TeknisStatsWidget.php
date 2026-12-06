<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectCategory;
use App\Enums\RoleName;
use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Project\ProjectCompanyScope;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeknisStatsWidget extends BaseWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Project';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([RoleName::Teknis->value, RoleName::Ppic->value]) ?? false;
    }

    protected function getStats(): array
    {
        $activeQuery = ProjectCompanyScope::apply(TransProjectHd::query())->whereHas('status', fn ($query) => $query
            ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]));
        $activeProjects = (clone $activeQuery)->count();
        $activeConstructionProjects = (clone $activeQuery)
            ->whereRelation('projectType', 'category', ProjectCategory::Konstruksi->value)
            ->count();
        $blockedProjects = ProjectCompanyScope::apply(TransProjectHd::query())->whereRelation('status', 'code', ProjectStatus::Blocked->value)->count();
        $blockedStages = ProjectCompanyScope::apply(TransProjectDt::query(), 'project')->whereRelation('status', 'code', ProjectStageStatus::Blocked->value)->count();
        $avgProgress = (int) round(
            $activeQuery->avg('progress_percentage') ?? 0
        );
        $completedThisMonth = ProjectCompanyScope::apply(TransProjectHd::query())->whereRelation('status', 'code', ProjectStatus::Completed->value)
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->count();

        return [
            Stat::make('Project Aktif', $activeProjects)
                ->color('info'),

            Stat::make('Project Konstruksi Berjalan', $activeConstructionProjects)
                ->description('Berjalan dan Terkendala')
                ->color('info'),

            Stat::make('Project Terkendala', $blockedProjects)
                ->color($blockedProjects > 0 ? 'warning' : 'success'),

            Stat::make('Tahap Terkendala', $blockedStages)
                ->color($blockedStages > 0 ? 'danger' : 'success'),

            Stat::make('Rata-rata Progress', $avgProgress.'%')
                ->color('primary'),

            Stat::make('Selesai Bulan Ini', $completedThisMonth)
                ->color('success'),
        ];
    }
}
