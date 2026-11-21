<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Filament\Resources\TransProjectHds\Widgets\ProjectSCurveChart;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Services\Project\BuildProjectSCurveService;
use App\Services\Project\ProjectSCurvePdfDataService;
use App\Services\Project\SCurve\SCurveResult;
use App\Support\Features;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Kurva S project Konstruksi (paket C). Hanya untuk project dengan planning final
 * dan flag planning aktif; selain itu 403.
 */
class ProjectSCurve extends Page
{
    use InteractsWithRecord;

    protected static string $resource = TransProjectHdResource::class;

    private ?SCurveResult $resultCache = null;

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return Features::constructionPlanning()
            && $record instanceof TransProjectHd
            && $record->isConstruction()
            && TransProjectHdResource::canView($record)
            && $record->hasFinalPlanning();
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(static::canAccess(['record' => $this->getRecord()]), 403);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Kurva S — '.$this->project()->code;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->project()->project_name.' · '.$this->project()->client?->name;
    }

    public function getBreadcrumb(): string
    {
        return 'Kurva S';
    }

    protected function getHeaderWidgets(): array
    {
        return [ProjectSCurveChart::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function content(Schema $schema): Schema
    {
        $result = $this->result();
        $reference = $result->referenceWeek();
        $status = $result->deviationStatus();
        $percent = fn (float $value): string => number_format($value, 2, ',', '.').'%';

        return $schema->components([
            Section::make('Ringkasan')->columnSpanFull()->schema([
                Grid::make(['default' => 1, 'md' => 4])->schema([
                    TextEntry::make('scurve_week')->label('Minggu berjalan')
                        ->state(($reference ? 'Minggu ke-'.$reference->number : '—').' dari '.$result->weekCount()),
                    TextEntry::make('scurve_planned')->label('Rencana s.d. minggu ini')->state($percent($result->plannedToDate())),
                    TextEntry::make('scurve_actual')->label('Realisasi')->state($percent($result->actualToDate())),
                    TextEntry::make('scurve_deviation')->label('Deviasi')->badge()->color($status['color'])
                        ->state(($result->deviation() > 0 ? '+' : '').$percent($result->deviation()).' · '.$status['label']),
                ]),
            ]),
            Section::make('Tabel per minggu')->columnSpanFull()->schema([
                View::make('filament.resources.trans-project-hds.pages.s-curve-weeks')
                    ->viewData(['result' => $result]),
            ]),
            Section::make('Rincian tahap')->columnSpanFull()->collapsible()->collapsed()->schema([
                View::make('filament.resources.trans-project-hds.pages.s-curve-stages')
                    ->viewData(['stages' => $this->stageRows()]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToProject')->label('Kembali ke Project')->color('gray')
                ->url(fn (): string => TransProjectHdResource::getUrl('view', ['record' => $this->project()])),
            Action::make('downloadSCurvePdf')->label('Unduh PDF')->icon('heroicon-o-arrow-down-tray')
                ->action(function (): StreamedResponse {
                    abort_unless(static::canAccess(['record' => $this->project()]), 403);
                    $data = app(ProjectSCurvePdfDataService::class)->execute($this->project());

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.s-curve', $data)->setPaper('a4', 'landscape')->output()),
                        'Kurva-S-'.Str::replace('/', '-', $this->project()->code).'.pdf',
                        ['Content-Type' => 'application/pdf'],
                    );
                }),
        ];
    }

    /**
     * Rincian tahap: rencana dari planning final, realisasi dari tahap pelaksanaan.
     *
     * @return list<array{sequence: int, name: string, weight: int, planned: string, actual: ?string, lateDays: ?int}>
     */
    private function stageRows(): array
    {
        return $this->project()->planning()->firstOrFail()->stages()->with('executionStage')->get()
            ->map(function (TransProjectPlanningDt $stage): array {
                $checkedAt = $stage->executionStage?->checked_at;

                return [
                    'sequence' => $stage->sequence,
                    'name' => $stage->work_name,
                    'weight' => $stage->progress_weight,
                    'planned' => $stage->start_date?->translatedFormat('d M Y').' – '.$stage->end_date?->translatedFormat('d M Y'),
                    'actual' => $checkedAt?->translatedFormat('d M Y'),
                    'lateDays' => $checkedAt !== null && $stage->end_date !== null ? (int) $stage->end_date->diffInDays($checkedAt, false) : null,
                ];
            })->values()->all();
    }

    private function result(): SCurveResult
    {
        return $this->resultCache ??= app(BuildProjectSCurveService::class)->execute($this->project());
    }

    private function project(): TransProjectHd
    {
        /** @var TransProjectHd */
        return $this->getRecord();
    }
}
