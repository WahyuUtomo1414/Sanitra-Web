<?php

namespace App\Services\Project;

use App\Models\TransProjectHd;
use App\Services\Project\SCurve\SCurveSvgRenderer;
use App\Services\Shared\PdfDocumentDataService;

/**
 * Data PDF Kurva S (paket C, KS-18): identitas project, ringkasan, grafik SVG, tabel per minggu.
 * Font inti DomPDF tidak punya glyph "−", "▲", "▶", jadi PDF memakai "-" dan "(kini)".
 */
class ProjectSCurvePdfDataService
{
    public function __construct(
        private BuildProjectSCurveService $build,
        private SCurveSvgRenderer $svg,
        private PdfDocumentDataService $document,
    ) {}

    /**
     * `$forClient` = true untuk unduhan Portal Client: periode dan daftar kendala tidak ditampilkan
     * (docs/task/portal-client/07-detail-konstruksi.md).
     *
     * @return array<string, mixed>
     */
    public function execute(TransProjectHd $project, bool $forClient = false): array
    {
        $result = $this->build->execute($project);
        $project->load(['company.picEmployee', 'client', 'picEmployee', 'finalPlanning.finalizedBy']);

        return [
            ...$this->document->company($project->company),
            'project' => $project,
            'planning' => $project->finalPlanning,
            'result' => $result,
            'chart' => $this->svg->dataUri($result, showIssues: ! $forClient),
            'hideIssues' => $forClient,
            'printedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
            'percent' => fn (?float $value): string => $value === null ? '—' : number_format($value, 2, ',', '.').'%',
            'signedPercent' => fn (?float $value): string => $value === null ? '—' : ($value > 0 ? '+' : ($value < 0 ? '-' : '')).number_format(abs($value), 2, ',', '.').'%',
        ];
    }
}
