<?php

namespace App\Filament\Widgets;

use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectHd;
use Filament\Widgets\ChartWidget;

class ProjectStatusChart extends ChartWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Status Project';

    protected function getData(): array
    {
        $counts = TransProjectHd::query()->join('ms_status', 'ms_status.id', '=', 'trans_project_hd.status_id')
            ->where('ms_status.type', ProjectStatus::type()->value)
            ->groupBy('ms_status.code')->selectRaw('ms_status.code, count(*) as total')->pluck('total', 'code');
        $statuses = ProjectStatus::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Project',
                    'data' => array_map(fn (ProjectStatus $status): int => (int) ($counts[$status->value] ?? 0), $statuses),
                    'backgroundColor' => ['#16a34a', '#f59e0b', '#64748b', '#ef4444'],
                ],
            ],
            'labels' => array_map(fn (ProjectStatus $status): string => $status->label(), $statuses),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
