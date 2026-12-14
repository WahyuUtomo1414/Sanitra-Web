<?php

namespace App\Filament\Client\Widgets;

use App\Enums\Status\ProjectStatus;
use App\Filament\Client\Resources\Projects\ProjectResource;
use App\Models\TransProjectHd;
use App\Services\Client\ClientPortalProjectScope;
use App\Services\Project\BuildProjectSCurveService;
use Filament\Widgets\Widget;

/**
 * Kartu project di Beranda Portal Client. Project berjalan dulu, lalu Selesai (P7), lalu yang terbaru. Penanda
 * keterlambatan Konstruksi memakai deviasi Kurva S yang sama dengan tampilan internal.
 */
class ClientProjectCards extends Widget
{
    protected string $view = 'filament.client.widgets.project-cards';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /**
     * @return list<array{code: string, name: string, category: string, statusLabel: string, statusColor: string, progress: float, startDate: ?string, endDate: ?string, lateLabel: ?string, lateColor: ?string, url: string}>
     */
    public function projects(): array
    {
        $order = [ProjectStatus::OnProgress->value => 0, ProjectStatus::Blocked->value => 0, ProjectStatus::Completed->value => 1, ProjectStatus::Cancelled->value => 2];

        return ClientPortalProjectScope::projects(auth()->user())
            ->with(['status', 'projectType', 'finalPlanning.status'])
            ->latest('start_date')
            ->get()
            ->sortBy(fn (TransProjectHd $project): int => $order[$project->status?->code] ?? 3)
            ->map(function (TransProjectHd $project): array {
                $status = ProjectStatus::tryFrom((string) $project->status?->code);
                $late = $project->isConstruction() && $project->hasFinalPlanning() && $status === ProjectStatus::OnProgress
                    ? app(BuildProjectSCurveService::class)->execute($project)->deviationStatus()
                    : null;

                return [
                    'code' => (string) $project->code,
                    'name' => (string) $project->project_name,
                    'category' => (string) $project->projectType?->category?->label(),
                    'statusLabel' => $status?->label() ?? '—',
                    'statusColor' => $status?->color() ?? 'gray',
                    'progress' => $project->displayProgress(),
                    'startDate' => $project->start_date?->translatedFormat('d M Y'),
                    'endDate' => $project->end_date?->translatedFormat('d M Y'),
                    'lateLabel' => $late !== null && $late['color'] !== 'success' ? $late['label'] : null,
                    'lateColor' => $late['color'] ?? null,
                    'url' => ProjectResource::getUrl('view', ['record' => $project]),
                ];
            })
            ->values()
            ->all();
    }
}
