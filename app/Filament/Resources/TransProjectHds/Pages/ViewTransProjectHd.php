<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectPlanningHd;
use App\Support\Features;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTransProjectHd extends ViewRecord
{
    protected static string $resource = TransProjectHdResource::class;

    public function getSubheading(): ?string
    {
        if ($this->record->status?->code === ProjectStatus::Blocked->value) {
            return 'Project terkendala. Selesaikan kendala untuk melanjutkan.';
        }

        return $this->planning() !== null && ! $this->planning()->isFinal()
            ? 'Planning belum difinalisasi. Tahap pelaksanaan dibuat setelah planning final.'
            : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('planning')->icon('heroicon-o-calendar-days')->color('gray')
                ->label(fn (): string => 'Planning ('.($this->planning()?->isFinal() ? PlanningStatus::Final->label() : PlanningStatus::Draft->label()).')')
                ->visible(fn (): bool => $this->planning() !== null)
                ->url(fn (): string => TransProjectHdResource::getUrl('planning', ['record' => $this->record])),
            Action::make('sCurve')->label('Kurva S')->icon('heroicon-o-chart-bar')->color('gray')
                ->visible(fn (): bool => (bool) $this->planning()?->isFinal())
                ->url(fn (): string => TransProjectHdResource::getUrl('kurva-s', ['record' => $this->record])),
            Action::make('createBast')->label('Buat BAST')->icon('heroicon-o-document-plus')
                ->authorize('Create:TransBast')
                ->visible(fn (): bool => $this->record->status?->code !== ProjectStatus::Cancelled->value)
                ->url(fn (): string => TransBastResource::getUrl('create', ['project' => $this->record->getKey()])),
        ];
    }

    /**
     * Planning project Konstruksi (paket B). Null bila flag mati, bukan Konstruksi, atau belum ada.
     */
    private function planning(): ?TransProjectPlanningHd
    {
        if (! Features::constructionPlanning() || ! $this->record->isConstruction()) {
            return null;
        }

        return $this->record->planning()->with('status')->first();
    }
}
