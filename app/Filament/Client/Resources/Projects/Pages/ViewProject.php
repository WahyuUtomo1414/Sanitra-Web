<?php

namespace App\Filament\Client\Resources\Projects\Pages;

use App\Filament\Client\Resources\Projects\ProjectResource;
use App\Models\TransProjectHd;
use App\Services\Client\ClientPortalProjectScope;
use App\Services\Project\ProjectSCurvePdfDataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Detail project di Portal Client (docs/task/portal-client/06, 07, 08). Record selalu dicari lewat
 * ClientPortalProjectScope: project klien lain atau Support Service menghasilkan 404.
 */
class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return ClientPortalProjectScope::findProjectOrFail(auth()->user(), $key)
            ->loadMissing(['status', 'projectType', 'picEmployee', 'finalPlanning.status']);
    }

    public function getTitle(): string
    {
        return (string) $this->project()->project_name;
    }

    public function getSubheading(): ?string
    {
        return $this->project()->code.' · '.$this->project()->projectType?->category?->label();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSCurvePdf')->label('Unduh PDF Kurva S')->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => $this->hasSCurve())
                ->action(function (): StreamedResponse {
                    $project = ClientPortalProjectScope::findProjectOrFail(auth()->user(), $this->project()->getKey());
                    abort_unless($project->isConstruction() && $project->hasFinalPlanning(), 404);
                    $data = app(ProjectSCurvePdfDataService::class)->execute($project, forClient: true);

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.s-curve', $data)->setPaper('a4', 'landscape')->output()),
                        'Kurva-S-'.Str::replace('/', '-', $project->code).'.pdf',
                        ['Content-Type' => 'application/pdf'],
                    );
                }),
        ];
    }

    private function hasSCurve(): bool
    {
        return $this->project()->isConstruction() && $this->project()->hasFinalPlanning();
    }

    private function project(): TransProjectHd
    {
        /** @var TransProjectHd */
        return $this->getRecord();
    }
}
