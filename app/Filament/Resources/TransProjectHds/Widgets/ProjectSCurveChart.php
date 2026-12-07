<?php

namespace App\Filament\Resources\TransProjectHds\Widgets;

use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Project\BuildProjectSCurveService;
use App\Services\Project\SCurve\SCurveWeek;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

/**
 * Grafik Kurva S (paket C) di halaman Kurva S project. Chart.js bawaan Filament,
 * tanpa plugin: periode kendala digambar sebagai dataset batang transparan.
 */
class ProjectSCurveChart extends ChartWidget
{
    public ?TransProjectHd $record = null;

    protected ?string $heading = 'Kurva S — rencana vs realisasi kumulatif';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '400px';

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

    /**
     * Tooltip per minggu menampilkan pekerjaan yang selesai dan yang direncanakan berjalan pada minggu itu.
     */
    protected function getOptions(): RawJs
    {
        // Opsi RawJs dicetak mentah di dalam atribut x-data="…": tanda kutip JSON di-escape sebagai entitas HTML
        // (browser mengembalikannya sebelum Alpine membaca ekspresi).
        $works = e(json_encode($this->weekWorks(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_THROW_ON_ERROR));

        return RawJs::make(<<<JS
            {
                layout: { padding: { top: 18, right: 12 } },
                datasets: { line: { clip: false } },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: { stepSize: 25, padding: 8, callback: (value) => value + '%' },
                        grid: {
                            color: (context) => context.tick?.value === 100 ? 'rgba(22, 163, 74, 0.45)' : 'rgba(148, 163, 184, 0.25)',
                            lineWidth: (context) => context.tick?.value === 100 ? 1.5 : 1,
                        },
                    },
                    x: { grid: { display: false } },
                },
                plugins: {
                    legend: { display: true, position: 'bottom', labels: { padding: 16 } },
                    tooltip: {
                        callbacks: {
                            label: (item) => item.dataset.type === 'bar'
                                ? 'Ada periode kendala'
                                : item.dataset.label + ': ' + Number(item.parsed.y).toFixed(1).replace('.0', '') + '%',
                            afterBody: (items) => {
                                const week = {$works}[items[0]?.dataIndex];
                                if (! week) { return []; }
                                const lines = [];
                                if (week.done.length) { lines.push('', 'Selesai minggu ini:', ...week.done.map((name) => '• ' + name)); }
                                if (week.planned.length) { lines.push('', 'Rencana berjalan:', ...week.planned.map((name) => '• ' + name)); }
                                return lines;
                            },
                        },
                    },
                },
            }
        JS);
    }

    /**
     * Per minggu: baris daun yang dicentang pada minggu itu dan yang rentang rencananya beririsan dengan minggu itu.
     *
     * @return list<array{done: list<string>, planned: list<string>}>
     */
    private function weekWorks(): array
    {
        $result = app(BuildProjectSCurveService::class)->execute($this->record);
        $stages = $this->record->stages()->orderBy('sequence')->get();
        $numbers = TransProjectDt::displayNumbers($stages);
        $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id')->all();
        $leaves = $stages->reject(fn (TransProjectDt $stage): bool => in_array($stage->id, $parentIds, true));
        $label = fn (TransProjectDt $stage): string => ($numbers[$stage->id] ?? '').' '.$stage->work_name;
        $limit = function (Collection $names): array {
            $names = $names->values();

            return $names->count() > 6
                ? [...$names->take(5)->all(), sprintf('+%d pekerjaan lain', $names->count() - 5)]
                : $names->all();
        };

        return collect($result->weeks)->map(fn (SCurveWeek $week): array => [
            'done' => $limit($leaves->filter(fn (TransProjectDt $stage): bool => $stage->isChecked() && $stage->checked_at !== null
                && CarbonImmutable::parse($stage->checked_at)->betweenIncluded($week->start->startOfDay(), $week->end->endOfDay()))->map($label)),
            'planned' => $limit($leaves->filter(fn (TransProjectDt $stage): bool => $stage->start_date !== null && $stage->end_date !== null
                && $stage->start_date->lte($week->end) && $stage->end_date->gte($week->start))->map($label)),
        ])->values()->all();
    }

    protected function getType(): string
    {
        return 'line';
    }
}
