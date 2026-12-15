<?php

namespace App\Filament\Client\Widgets;

use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Client\Resources\Projects\ProjectResource;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Client\ClientPortalProjectScope;
use App\Services\Project\BuildProjectSCurveService;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/**
 * Beranda Portal Client: ringkasan jumlah project lalu kartu per project. Project berjalan dulu, lalu Selesai (P7),
 * lalu yang terbaru. Rencana vs realisasi dan penanda keterlambatan Konstruksi memakai Kurva S yang sama dengan
 * tampilan internal.
 */
class ClientProjectCards extends Widget
{
    protected string $view = 'filament.client.widgets.project-cards';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /** @var list<array<string, mixed>>|null */
    private ?array $projectCards = null;

    /**
     * @return list<array{code: string, name: string, category: string, statusLabel: string, statusColor: string, isRunning: bool, progress: float, planned: ?float, scheduleLabel: ?string, scheduleColor: ?string, currentStage: ?string, currentStageLabel: string, stagesDone: int, stagesTotal: int, startDate: ?string, endDate: ?string, timeLabel: ?string, timeColor: string, url: string}>
     */
    public function projects(): array
    {
        if ($this->projectCards !== null) {
            return $this->projectCards;
        }

        $order = [ProjectStatus::OnProgress->value => 0, ProjectStatus::Blocked->value => 0, ProjectStatus::Completed->value => 1, ProjectStatus::Cancelled->value => 2];

        return $this->projectCards = ClientPortalProjectScope::projects(auth()->user())
            ->with(['status', 'projectType', 'finalPlanning.status', 'stages.status'])
            ->latest('start_date')
            ->get()
            ->sortBy(fn (TransProjectHd $project): int => $order[$project->status?->code] ?? 3)
            ->map(fn (TransProjectHd $project): array => $this->card($project))
            ->values()
            ->all();
    }

    /**
     * @return array{running: int, completed: int, needsAttention: int}
     */
    public function summary(): array
    {
        $projects = collect($this->projects());

        return [
            'running' => $projects->where('isRunning', true)->count(),
            'completed' => $projects->where('statusLabel', ProjectStatus::Completed->label())->count(),
            'needsAttention' => $projects->whereIn('scheduleColor', ['warning', 'danger'])->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(TransProjectHd $project): array
    {
        $status = ProjectStatus::tryFrom((string) $project->status?->code);
        $isRunning = in_array($status, [ProjectStatus::OnProgress, ProjectStatus::Blocked], true);
        $sCurve = $project->isConstruction() && $project->hasFinalPlanning() && $status === ProjectStatus::OnProgress
            ? app(BuildProjectSCurveService::class)->execute($project)
            : null;
        $schedule = $sCurve?->deviationStatus();
        $leafStages = $this->leafStages($project->stages);
        $currentStage = $leafStages->first(fn (TransProjectDt $stage): bool => $stage->status?->code === ProjectStageStatus::OnProgress->value)
            ?? $leafStages->first(fn (TransProjectDt $stage): bool => $stage->status?->code !== ProjectStageStatus::Completed->value);

        return [
            'code' => (string) $project->code,
            'name' => (string) $project->project_name,
            'category' => (string) $project->projectType?->category?->label(),
            'statusLabel' => $status?->label() ?? '—',
            'statusColor' => $status?->color() ?? 'gray',
            'isRunning' => $isRunning,
            'progress' => $project->displayProgress(),
            'planned' => $sCurve?->plannedToDate(),
            'scheduleLabel' => $schedule['label'] ?? null,
            'scheduleColor' => $schedule['color'] ?? null,
            'currentStage' => $isRunning ? $currentStage?->work_name : null,
            'currentStageLabel' => $currentStage?->status?->code === ProjectStageStatus::OnProgress->value ? 'Sedang dikerjakan' : 'Tahap berikutnya',
            'stagesDone' => $leafStages->filter(fn (TransProjectDt $stage): bool => $stage->status?->code === ProjectStageStatus::Completed->value)->count(),
            'stagesTotal' => $leafStages->count(),
            'startDate' => $project->start_date?->translatedFormat('d M Y'),
            'endDate' => $project->end_date?->translatedFormat('d M Y'),
            ...$this->timeLeft($project, $isRunning),
            'url' => ProjectResource::getUrl('view', ['record' => $project]),
        ];
    }

    /**
     * Tahap yang benar-benar dikerjakan: tahap induk (yang punya sub) tidak dihitung, urut sesuai jadwal.
     *
     * @param  Collection<int, TransProjectDt>  $stages
     * @return Collection<int, TransProjectDt>
     */
    private function leafStages(Collection $stages): Collection
    {
        $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id')->unique();

        return $stages->reject(fn (TransProjectDt $stage): bool => $parentIds->contains($stage->id))->sortBy('sequence')->values();
    }

    /**
     * @return array{timeLabel: ?string, timeColor: string}
     */
    private function timeLeft(TransProjectHd $project, bool $isRunning): array
    {
        if (! $isRunning || $project->end_date === null) {
            return ['timeLabel' => null, 'timeColor' => 'gray'];
        }

        $days = (int) today()->diffInDays($project->end_date->startOfDay(), false);

        return match (true) {
            $days > 0 => ['timeLabel' => "Sisa {$days} hari", 'timeColor' => 'gray'],
            $days === 0 => ['timeLabel' => 'Target selesai hari ini', 'timeColor' => 'warning'],
            default => ['timeLabel' => 'Lewat '.abs($days).' hari dari target', 'timeColor' => 'danger'],
        };
    }
}
