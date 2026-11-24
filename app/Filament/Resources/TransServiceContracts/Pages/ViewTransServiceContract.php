<?php

namespace App\Filament\Resources\TransServiceContracts\Pages;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceContract;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTransServiceContract extends ViewRecord
{
    protected static string $resource = TransServiceContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    /** Banner layanan ditangguhkan saat project Terkendala (tunggakan atau kendala lapangan). */
    public function getSubheading(): ?string
    {
        /** @var TransServiceContract $contract */
        $contract = $this->getRecord();
        $project = $contract->project()->with(['status', 'issues.status'])->first();

        if ($project?->status?->code !== ProjectStatus::Blocked->value) {
            return null;
        }

        $issue = $project->issues->first(fn ($issue): bool => $issue->status?->code === 'open');

        return 'Layanan ditangguhkan: '.($issue?->description ?? 'project sedang terkendala').'.';
    }
}
