<?php

namespace App\Services\Client;

use App\Enums\Status\BastStatus;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransBast;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Project\BuildProjectSCurveService;
use App\Services\Project\BuildStageGanttService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Data halaman Lihat project di Portal Client (docs/task/portal-client/06, 07, 08). Angka Gantt dan Kurva S memakai
 * service yang sama dengan panel internal; yang dibuang hanya data internal: penanda kendala, termin, dan catatan.
 * Pemanggil wajib memberi project yang sudah lolos ClientPortalProjectScope.
 */
class BuildClientPortalProjectService
{
    public function __construct(
        private BuildStageGanttService $gantt,
        private BuildProjectSCurveService $sCurve,
    ) {}

    /**
     * Tahap project. Konstruksi memakai nomor 1, 1.1 dan bobot efektif; Konsultan datar.
     *
     * @return list<array{number: string, name: string, weight: string, statusLabel: string, statusColor: string, plannedEnd: ?string, completedAt: ?string, isSub: bool}>
     */
    public function stages(TransProjectHd $project): array
    {
        $stages = $project->stages()->with('status')->orderBy('sequence')->get();
        $numbers = TransProjectDt::displayNumbers($stages);
        $weights = TransProjectDt::effectiveWeights($stages);
        $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id');

        return $stages->map(function (TransProjectDt $stage) use ($numbers, $weights, $parentIds): array {
            $status = ProjectStageStatus::tryFrom((string) $stage->status?->code);
            $weight = $parentIds->contains($stage->id) ? (float) $stage->progress_weight : (float) ($weights[$stage->id] ?? $stage->progress_weight);

            return [
                'number' => $numbers[$stage->id] ?? (string) $stage->sequence,
                'name' => (string) $stage->work_name,
                'weight' => Number::format($weight, maxPrecision: 2, locale: 'id').'%',
                'statusLabel' => $status?->label() ?? '—',
                'statusColor' => $status?->color() ?? 'gray',
                'plannedEnd' => $stage->end_date?->translatedFormat('d M Y'),
                'completedAt' => $stage->checked_at?->translatedFormat('d M Y'),
                'isSub' => $stage->parent_id !== null,
            ];
        })->values()->all();
    }

    /**
     * Gantt project Konstruksi tanpa penanda kendala (kendala adalah catatan internal, README §4).
     *
     * @return array<string, mixed>|null
     */
    public function gantt(TransProjectHd $project): ?array
    {
        if (! $project->isConstruction() || ! $project->hasFinalPlanning() || ! $project->stages()->exists()) {
            return null;
        }

        $gantt = $this->gantt->forProject($project);
        $gantt['rows'] = array_map(fn (array $row): array => ['hasIssue' => false, 'issueInChild' => false] + $row, $gantt['rows']);

        return $gantt;
    }

    /**
     * Ringkasan Kurva S (rencana, realisasi, deviasi) tanpa data termin.
     *
     * @return array{planned: string, actual: string, deviation: string, label: string, color: string}|null
     */
    public function sCurveSummary(TransProjectHd $project): ?array
    {
        if (! $project->isConstruction() || ! $project->hasFinalPlanning()) {
            return null;
        }

        $result = $this->sCurve->execute($project);
        $status = $result->deviationStatus();
        $percent = fn (float $value): string => number_format($value, 2, ',', '.').'%';

        return [
            'planned' => $percent($result->plannedToDate()),
            'actual' => $percent($result->actualToDate()),
            'deviation' => ($result->deviation() > 0 ? '+' : '').$percent($result->deviation()),
            'label' => $status['label'],
            'color' => $status['color'],
        ];
    }

    /**
     * BAST bertanda tangan (Signed) milik project ini. Tautan unduh adalah tautan sementara bertanda tangan
     * `/berkas?path=` yang dibuat di server untuk file BAST itu saja, bukan dari path kiriman browser.
     *
     * @return list<array{code: string, title: string, kind: string, date: ?string, url: ?string}>
     */
    public function signedBasts(TransProjectHd $project): array
    {
        return $project->basts()
            ->where('client_id', $project->client_id)
            ->whereRelation('status', 'code', BastStatus::Signed->value)
            ->whereRelation('status', 'type', BastStatus::type()->value)
            ->orderBy('transaction_date')
            ->get()
            ->map(fn (TransBast $bast): array => [
                'code' => (string) $bast->code,
                'title' => (string) ($bast->document_title ?: 'Berita Acara Serah Terima'),
                'kind' => $bast->kind->label(),
                'date' => $bast->transaction_date?->translatedFormat('d M Y'),
                'url' => filled($bast->signed_file_path) && dirname((string) $bast->signed_file_path) === 'documents/bast/'.$bast->id
                    ? Storage::disk('local')->temporaryUrl($bast->signed_file_path, now()->addMinutes(5), ['Content-Disposition' => 'attachment'])
                    : null,
            ])
            ->values()
            ->all();
    }
}
