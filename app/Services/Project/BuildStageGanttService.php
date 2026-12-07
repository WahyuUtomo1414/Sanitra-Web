<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\TermStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\Project\SCurve\SCurveCalculator;
use App\Services\Project\SCurve\SCurveResult;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data Gantt read-only untuk tahap Konstruksi (docs/task/konstruksi-bertingkat/05-gantt-ringkasan.md):
 * timeline per hari dari tanggal mulai project, dikelompokkan per minggu (M1, M2, … sama dengan Kurva S)
 * dan per bulan. Dipakai halaman project (rencana vs realisasi) dan halaman Planning (rencana saja).
 *
 * @phpstan-type GanttBar array{offset: int, length: int}
 * @phpstan-type GanttRow array{id: int, parentId: ?int, number: string, name: string, isSub: bool, isParent: bool, weight: float, start: ?string, end: ?string, plan: ?GanttBar, actual: ?GanttBar, actualDone: bool, checkedAt: ?string, hasIssue: bool, issueInChild: bool, duration: int, points: list<string>}
 * @phpstan-type GanttData array{start: string, days: int, todayIndex: ?int, months: list<array{label: string, span: int}>, weeks: list<array{label: string, span: int}>, dayLabels: list<array{day: int, weekday: string, isWeekend: bool}>, rows: list<GanttRow>, cumulative: list<array{label: string, span: int, plannedWeekly: ?float, planned: ?float, actual: ?float}>}
 */
class BuildStageGanttService
{
    /** Singkatan nama hari, indeks = Carbon dayOfWeek (0 = Minggu). */
    private const WEEKDAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    public function __construct(
        private BuildProjectSCurveService $sCurve,
        private SCurveCalculator $calculator,
    ) {}

    /**
     * Rencana dari tanggal tahap pelaksanaan (salinan planning final), realisasi dari tanggal centang.
     *
     * @return GanttData
     */
    public function forProject(TransProjectHd $project, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $stages = $project->stages()->with('status')->orderBy('sequence')->get();
        $result = $project->hasFinalPlanning() ? $this->sCurve->execute($project, $today) : null;

        $issueStageIds = $project->issues()
            ->whereHas('status', fn (Builder $query): Builder => $query
                ->where('type', ProjectIssueStatus::type()->value)
                ->where('code', ProjectIssueStatus::Open->value))
            ->pluck('project_dt_id')->filter()->all();

        $isRunning = in_array($project->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true);
        $rangeEnd = CarbonImmutable::parse($project->end_date);
        foreach ($stages as $stage) {
            if ($stage->checked_at !== null) {
                $rangeEnd = $rangeEnd->max(CarbonImmutable::parse($stage->checked_at));
            }
        }
        if ($isRunning) {
            $rangeEnd = $rangeEnd->max($today);
        }

        return $this->build(CarbonImmutable::parse($project->start_date), $rangeEnd, $today, $stages, $issueStageIds, $result, withActual: true);
    }

    /**
     * Rencana planning (Draft atau Final), tanpa realisasi.
     *
     * @return GanttData
     */
    public function forPlanning(TransProjectPlanningHd $planning, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $project = $planning->project;
        $stages = $planning->stages()->orderBy('sequence')->get();
        $weights = TransProjectPlanningDt::effectiveWeights($stages);

        $planned = $stages
            ->filter(fn (TransProjectPlanningDt $stage): bool => $stage->start_date !== null && $stage->end_date !== null && $weights[$stage->id] > 0)
            ->map(fn (TransProjectPlanningDt $stage): array => [
                'weight' => $weights[$stage->id],
                'start' => CarbonImmutable::parse($stage->start_date),
                'end' => CarbonImmutable::parse($stage->end_date),
            ])->values()->all();

        $result = $this->calculator->calculate(
            projectStart: CarbonImmutable::parse($project->start_date),
            projectEnd: CarbonImmutable::parse($project->end_date),
            plannedStages: $planned,
            actualStages: [],
            today: $today,
            isRunning: false,
        );

        return $this->build(CarbonImmutable::parse($project->start_date), CarbonImmutable::parse($project->end_date), $today, $stages, [], $result, withActual: false);
    }

    /**
     * Alur tahap dan kartu ringkasan project Konstruksi (05 §5.1). Alur dibangun dari tahap induk project
     * (bukan label tetap), sehingga mengikuti tahap yang benar-benar ada: tahap induk selesai bila
     * dicentang (tahap dengan sub-pekerjaan tercentang otomatis saat semua sub selesai).
     *
     * @return array{planningFinal: bool, stages: list<array{number: int, name: string, state: string}>, current: ?array{number: int, name: string}, next: ?array{number: int, name: string}, plannedToDate: float, actualToDate: float, deviation: float, deviationLabel: string, deviationColor: string, termsReady: int, termsBilled: int, termsTotal: int}
     */
    public function summary(TransProjectHd $project, ?CarbonImmutable $today = null): array
    {
        $planning = $project->loadMissing('planning.status')->planning;
        $stages = $project->stages()->with('status')->orderBy('sequence')->get();
        $result = $project->hasFinalPlanning() ? $this->sCurve->execute($project, $today) : null;

        $roots = $stages->whereNull('parent_id')->values();
        $currentIndex = $roots->search(fn (TransProjectDt $stage): bool => ! $stage->isChecked());

        $segments = $roots->map(fn (TransProjectDt $stage, int $index): array => [
            'number' => $index + 1,
            'name' => (string) $stage->work_name,
            'state' => match (true) {
                $stage->isChecked() => 'done',
                $index === $currentIndex => 'current',
                default => 'pending',
            },
        ])->all();

        $pick = fn (int|false $index): ?array => $index !== false && isset($segments[$index])
            ? ['number' => $segments[$index]['number'], 'name' => $segments[$index]['name']]
            : null;

        $terms = $project->order?->terms()->with('status')->get() ?? collect();
        $status = $result?->deviationStatus() ?? ['label' => 'Belum ada planning final', 'color' => 'gray'];

        return [
            'planningFinal' => (bool) $planning?->isFinal(),
            'stages' => $segments,
            'current' => $pick($currentIndex),
            'next' => $pick($currentIndex === false ? false : $currentIndex + 1),
            'plannedToDate' => $result?->plannedToDate() ?? 0.0,
            'actualToDate' => $result?->actualToDate() ?? (float) $project->progress_percentage,
            'deviation' => $result?->deviation() ?? 0.0,
            'deviationLabel' => $status['label'],
            'deviationColor' => $status['color'],
            'termsReady' => $terms->filter(fn ($term): bool => $term->status?->code === TermStatus::ReadyToBill->value)->count(),
            'termsBilled' => $terms->filter(fn ($term): bool => in_array($term->status?->code, [TermStatus::Invoiced->value, TermStatus::Paid->value], true))->count(),
            'termsTotal' => $terms->count(),
        ];
    }

    /**
     * @param  Collection<int, TransProjectDt>|Collection<int, TransProjectPlanningDt>  $stages
     * @param  list<int>  $issueStageIds
     * @return GanttData
     */
    private function build(CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $today, Collection $stages, array $issueStageIds, ?SCurveResult $result, bool $withActual): array
    {
        $start = $start->startOfDay();
        $end = $end->startOfDay()->max($start);
        $days = (int) $start->diffInDays($end) + 1;
        $offset = fn (?CarbonImmutable $date): int => (int) $start->diffInDays($date->startOfDay(), false);

        /** @var class-string<TransProjectDt|TransProjectPlanningDt> $model */
        $model = $stages->first() !== null ? $stages->first()::class : TransProjectDt::class;
        $numbers = $model::displayNumbers($stages);
        $weights = $model::effectiveWeights($stages);
        $childCounts = $stages->whereNotNull('parent_id')->countBy('parent_id');

        $rows = [];
        foreach ($stages as $stage) {
            $planStart = $stage->start_date !== null ? CarbonImmutable::parse($stage->start_date) : null;
            $planEnd = $stage->end_date !== null ? CarbonImmutable::parse($stage->end_date) : null;
            $isParent = ($childCounts[$stage->id] ?? 0) > 0;

            $actual = null;
            $actualDone = false;
            if ($withActual && $stage instanceof TransProjectDt && $planStart !== null) {
                if ($stage->isChecked() && $stage->checked_at !== null) {
                    $actualDone = true;
                    $actualEnd = CarbonImmutable::parse($stage->checked_at);
                    $actualStart = $planStart->min($actualEnd);
                    $actual = $this->bar($offset($actualStart), $offset($actualEnd), $days);
                } elseif ($planStart->lessThanOrEqualTo($today)) {
                    $actual = $this->bar($offset($planStart), $offset($today), $days);
                }
            }

            $rows[] = [
                'id' => $stage->id,
                'parentId' => $stage->parent_id,
                'number' => $numbers[$stage->id] ?? (string) $stage->sequence,
                'name' => (string) $stage->work_name,
                'isSub' => $stage->parent_id !== null,
                'isParent' => $isParent,
                'weight' => $isParent ? (float) $stage->progress_weight : $weights[$stage->id],
                'start' => $planStart?->toDateString(),
                'end' => $planEnd?->toDateString(),
                'plan' => $planStart !== null && $planEnd !== null ? $this->bar($offset($planStart), $offset($planEnd), $days) : null,
                'actual' => $actual,
                'actualDone' => $actualDone,
                'checkedAt' => $actualDone ? CarbonImmutable::parse($stage->checked_at)->toDateString() : null,
                'hasIssue' => in_array($stage->id, $issueStageIds, true),
                'issueInChild' => false,
                'duration' => $planStart !== null && $planEnd !== null ? (int) $planStart->diffInDays($planEnd) + 1 : 0,
                'points' => array_values(array_slice($stage->work_detail ?? [], 0, 3)),
            ];
        }

        // Tahap induk hanya diberi penanda (bukan bar merah) bila salah satu sub-pekerjaannya punya kendala terbuka.
        $parentsWithIssue = collect($rows)->where('hasIssue', true)->pluck('parentId')->filter()->all();
        foreach ($rows as $index => $row) {
            if (in_array($row['id'], $parentsWithIssue, true)) {
                $rows[$index]['issueInChild'] = true;
            }
        }

        return [
            'start' => $start->toDateString(),
            'days' => $days,
            'todayIndex' => $today->betweenIncluded($start, $end) ? $offset($today) : null,
            'months' => $this->months($start, $days),
            'weeks' => $this->weeks($days),
            // Sabtu dan Minggu ditandai merah (hari libur kerja), nama hari disingkat: Sen, Sel, ...
            'dayLabels' => collect(range(0, $days - 1))->map(fn (int $index): array => [
                'day' => $start->addDays($index)->day,
                'weekday' => self::WEEKDAY_NAMES[$start->addDays($index)->dayOfWeek],
                'isWeekend' => $start->addDays($index)->isWeekend(),
            ])->all(),
            'rows' => $rows,
            'cumulative' => $this->cumulative($days, $result, $withActual),
        ];
    }

    /** @return array{offset: int, length: int}|null */
    private function bar(int $from, int $to, int $days): ?array
    {
        $from = max(0, $from);
        $to = min($days - 1, $to);

        return $to < $from ? null : ['offset' => $from, 'length' => $to - $from + 1];
    }

    /** @return list<array{label: string, span: int}> */
    private function months(CarbonImmutable $start, int $days): array
    {
        $months = [];
        for ($index = 0; $index < $days; $index++) {
            $label = $start->addDays($index)->translatedFormat('M Y');
            $last = array_key_last($months);

            if ($last !== null && $months[$last]['label'] === $label) {
                $months[$last]['span']++;
            } else {
                $months[] = ['label' => $label, 'span' => 1];
            }
        }

        return $months;
    }

    /** @return list<array{label: string, span: int}> */
    private function weeks(int $days): array
    {
        return collect(range(1, (int) ceil($days / 7)))
            ->map(fn (int $number): array => ['label' => 'M'.$number, 'span' => min(7, $days - 7 * ($number - 1))])
            ->all();
    }

    /** @return list<array{label: string, span: int, plannedWeekly: ?float, planned: ?float, actual: ?float}> */
    private function cumulative(int $days, ?SCurveResult $result, bool $withActual): array
    {
        $weeks = $this->weeks($days);

        return collect($weeks)->map(function (array $week, int $index) use ($result, $withActual): array {
            $scurveWeek = $result?->weeks[$index] ?? null;

            return [...$week, 'plannedWeekly' => $scurveWeek?->plannedWeekly, 'planned' => $scurveWeek?->plannedCumulative, 'actual' => $withActual ? $scurveWeek?->actualCumulative : null];
        })->all();
    }
}
