<?php

namespace App\Filament\Resources\TransProjectHds\Widgets;

use App\Models\TransProjectHd;
use App\Services\Project\BuildProjectSCurveService;
use App\Services\Project\SCurve\SCurveWeek;
use Filament\Widgets\ChartWidget;

/**
 * Grafik Kurva S (paket C) di halaman Kurva S project. Chart.js bawaan Filament,
 * tanpa plugin: periode kendala digambar sebagai dataset batang transparan.
 */
class ProjectSCurveChart extends ChartWidget
{
    public ?TransProjectHd $record = null;

    protected ?string $heading = 'Kurva S — rencana vs realisasi kumulatif';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '360px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $result = app(BuildProjectSCurveService::class)->execute($this->record);
        $weeks = collect($result->weeks);
        $baseline = app(BuildProjectSCurveService::class)->baselinePlanned($this->record);

        return [
            'labels' => $weeks->map(fn (SCurveWeek $week): array => [
                $week->label().($week->isCurrent ? ' ▲' : ''),
                $week->period(),
            ])->all(),
            'datasets' => [
                [
                    'type' => 'line',
                    'label' => 'Rencana',
                    'data' => $weeks->map(fn (SCurveWeek $week): float => $week->plannedCumulative)->all(),
                    'borderColor' => 'rgb(71, 85, 105)',
                    'backgroundColor' => 'rgba(71, 85, 105, 0.1)',
                    'borderDash' => [6, 4],
                    'borderWidth' => 2,
                    'pointRadius' => 2,
                    'tension' => 0,
                    'fill' => false,
                ],
                [
                    'type' => 'line',
                    'label' => 'Realisasi',
                    'data' => $weeks->map(fn (SCurveWeek $week): ?float => $week->actualCumulative)->all(),
                    'borderColor' => 'rgb(22, 163, 74)',
                    'backgroundColor' => 'rgba(22, 163, 74, 0.1)',
                    'borderWidth' => 3,
                    'pointRadius' => 3,
                    'tension' => 0,
                    'stepped' => false,
                    'spanGaps' => false,
                    'fill' => false,
                ],
                ...($baseline === null ? [] : [[
                    'type' => 'line',
                    'label' => 'Rencana awal (v1)',
                    'data' => $baseline,
                    'borderColor' => 'rgb(148, 163, 184)',
                    'borderDash' => [2, 3],
                    'borderWidth' => 1.5,
                    'pointRadius' => 0,
                    'tension' => 0,
                    'fill' => false,
                ]]),
                [
                    'type' => 'bar',
                    'label' => 'Periode kendala',
                    'data' => $weeks->map(fn (SCurveWeek $week): ?int => $week->hasIssue ? 100 : null)->all(),
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'borderWidth' => 0,
                    'barPercentage' => 1.0,
                    'categoryPercentage' => 1.0,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['min' => 0, 'max' => 100, 'ticks' => ['stepSize' => 25]],
            ],
            'plugins' => [
                'legend' => ['display' => true, 'position' => 'bottom'],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
