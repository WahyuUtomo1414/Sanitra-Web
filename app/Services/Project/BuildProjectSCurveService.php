<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\Project\SCurve\SCurveCalculator;
use App\Services\Project\SCurve\SCurveIssuePeriod;
use App\Services\Project\SCurve\SCurveResult;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Paket C (KS-16, KS-17): Kurva S dari planning final (rencana) dan tahap pelaksanaan
 * yang dicentang (realisasi). Read-only, tanpa transaksi dan tanpa lock.
 */
class BuildProjectSCurveService
{
    /** @var list<array{weight: float, checked_at: CarbonImmutable}> Realisasi dari pemanggilan execute() terakhir. */
    private array $lastActualStages = [];

    public function __construct(private SCurveCalculator $calculator) {}

    public function execute(TransProjectHd $project, ?CarbonImmutable $today = null): SCurveResult
    {
        if (! $project->isConstruction() || ! $project->hasFinalPlanning()) {
            throw new DomainException('Kurva S membutuhkan planning final.');
        }

        $today ??= CarbonImmutable::today();
        $planning = $project->finalPlanning()->firstOrFail();

        $planned = $this->plannedStages($planning);

        $actualWeights = TransProjectDt::effectiveWeights($project->stages()->get(['id', 'parent_id', 'progress_weight']));

        $actual = $project->stages()
            ->whereNotNull('checked_at')
            ->whereHas('status', fn ($query) => $query
                ->where('type', ProjectStageStatus::type()->value)
                ->where('code', ProjectStageStatus::Completed->value))
            ->get()
            ->filter(fn (TransProjectDt $stage): bool => ($actualWeights[$stage->id] ?? 0) > 0)
            ->map(fn (TransProjectDt $stage): array => [
                'weight' => $actualWeights[$stage->id],
                'checked_at' => CarbonImmutable::parse($stage->checked_at),
            ])->values()->all();

        $issues = $project->issues()->with('stage')->orderBy('issue_date')->get()
            ->map(fn (TransProjectIssue $issue): SCurveIssuePeriod => new SCurveIssuePeriod(
                start: CarbonImmutable::parse($issue->issue_date),
                end: $issue->resolved_at !== null ? CarbonImmutable::parse($issue->resolved_at)->startOfDay() : $today,
                description: (string) $issue->description,
                stageName: $issue->stage?->work_name,
                isOpen: $issue->resolved_at === null,
            ))->values()->all();

        $result = $this->calculator->calculate(
            projectStart: CarbonImmutable::parse($project->start_date),
            projectEnd: CarbonImmutable::parse($project->end_date),
            plannedStages: $planned,
            actualStages: $actual,
            today: $today,
            isRunning: in_array($project->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true),
            issues: $issues,
        );

        $this->lastActualStages = $actual;

        return $result;
    }

    /**
     * Rencana kumulatif per minggu dari planning versi 1 (baseline), selaras dengan minggu Kurva S versi
     * final terbaru. Null bila belum ada revisi final (06 §6.2).
     *
     * @return list<float>|null
     */
    public function baselinePlanned(TransProjectHd $project, ?CarbonImmutable $today = null): ?array
    {
        $final = $project->finalPlanning()->first();
        $baseline = $project->baselinePlanning()->first();

        if ($final === null || $baseline === null || $final->is($baseline)) {
            return null;
        }

        $today ??= CarbonImmutable::today();
        $this->execute($project, $today);

        $result = $this->calculator->calculate(
            projectStart: CarbonImmutable::parse($project->start_date),
            projectEnd: CarbonImmutable::parse($project->end_date),
            plannedStages: $this->plannedStages($baseline),
            actualStages: $this->lastActualStages,
            today: $today,
            isRunning: in_array($project->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true),
        );

        return array_map(fn ($week): float => $week->plannedCumulative, $result->weeks);
    }

    /**
     * Baris daun bertanggal dengan bobot efektif (float): tahap induk 0, sub-pekerjaan = bobot tahap ÷ jumlah sub.
     *
     * @return list<array{weight: float, start: CarbonImmutable, end: CarbonImmutable}>
     */
    private function plannedStages(TransProjectPlanningHd $planning): array
    {
        $stages = $planning->stages()->get();
        $weights = TransProjectPlanningDt::effectiveWeights($stages);

        return $stages
            ->filter(fn (TransProjectPlanningDt $stage): bool => $stage->start_date !== null && $stage->end_date !== null && $weights[$stage->id] > 0)
            ->map(fn (TransProjectPlanningDt $stage): array => [
                'weight' => $weights[$stage->id],
                'start' => CarbonImmutable::parse($stage->start_date),
                'end' => CarbonImmutable::parse($stage->end_date),
            ])->values()->all();
    }
}
