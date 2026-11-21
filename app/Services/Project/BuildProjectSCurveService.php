<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\TransProjectPlanningDt;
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
    public function __construct(private SCurveCalculator $calculator) {}

    public function execute(TransProjectHd $project, ?CarbonImmutable $today = null): SCurveResult
    {
        if (! $project->isConstruction() || ! $project->hasFinalPlanning()) {
            throw new DomainException('Kurva S membutuhkan planning final.');
        }

        $today ??= CarbonImmutable::today();
        $planning = $project->planning()->firstOrFail();

        $planned = $planning->stages()->get()
            ->filter(fn (TransProjectPlanningDt $stage): bool => $stage->start_date !== null && $stage->end_date !== null)
            ->map(fn (TransProjectPlanningDt $stage): array => [
                'weight' => (int) $stage->progress_weight,
                'start' => CarbonImmutable::parse($stage->start_date),
                'end' => CarbonImmutable::parse($stage->end_date),
            ])->values()->all();

        $actual = $project->stages()
            ->whereNotNull('checked_at')
            ->whereHas('status', fn ($query) => $query
                ->where('type', ProjectStageStatus::type()->value)
                ->where('code', ProjectStageStatus::Completed->value))
            ->get()
            ->map(fn (TransProjectDt $stage): array => [
                'weight' => (int) $stage->progress_weight,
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

        return $this->calculator->calculate(
            projectStart: CarbonImmutable::parse($project->start_date),
            projectEnd: CarbonImmutable::parse($project->end_date),
            plannedStages: $planned,
            actualStages: $actual,
            today: $today,
            isRunning: in_array($project->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true),
            issues: $issues,
        );
    }
}
