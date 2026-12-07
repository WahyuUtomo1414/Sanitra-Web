<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransProjectPlanningHd;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class ViewTransProjectHd extends ViewRecord
{
    protected static string $resource = TransProjectHdResource::class;

    /**
     * Relasi yang dibaca berulang oleh tombol header, infolist, ringkasan, dan Gantt dimuat sekali di sini
     * (laporan analisa 6 Des §1.1). `refresh()` ikut memuat ulang relasi ini.
     */
    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->loadMissing(['status', 'projectType', 'finalPlanning.status', 'planning.status']);
    }

    /** Dipicu relation manager Tahap: progres, status, dan aksi header ikut diperbarui tanpa memuat ulang halaman. */
    #[On('project-updated')]
    public function refreshProject(): void
    {
        $this->record->refresh();
    }

    public function getSubheading(): ?string
    {
        if ($this->record->status?->code === ProjectStatus::Blocked->value) {
            return $this->record->isSupportService()
                ? 'Project terkendala: layanan ditangguhkan (LKH tidak dapat diisi). Termin bulanan tetap ditagih.'
                : 'Project terkendala. Selesaikan kendala untuk melanjutkan.';
        }

        if ($this->record->isSupportService() && $this->record->serviceContract === null) {
            return 'Project Support Service belum memiliki kontrak layanan.';
        }

        if ($this->planning() !== null && ! $this->planning()->isFinal()) {
            return $this->planning()->version > 1
                ? sprintf('Revisi planning versi %d masih Draft. Tahap pelaksanaan disesuaikan setelah revisi difinalisasi.', $this->planning()->version)
                : 'Planning belum difinalisasi. Tahap pelaksanaan dibuat setelah planning final.';
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Project Selesai/Dibatalkan tidak bisa diubah (EditTransProjectHd menolak), jadi tombolnya disembunyikan.
            EditAction::make()->visible(fn (): bool => ! in_array($this->record->status?->code, [ProjectStatus::Completed->value, ProjectStatus::Cancelled->value], true)),
            Action::make('planning')->icon('heroicon-o-calendar-days')->color('gray')
                ->label(fn (): string => 'Planning ('.($this->planning()?->isFinal() ? PlanningStatus::Final->label() : PlanningStatus::Draft->label()).')')
                ->visible(fn (): bool => $this->planning() !== null)
                ->url(fn (): string => TransProjectHdResource::getUrl('planning', ['record' => $this->record])),
            Action::make('sCurve')->label('Kurva S')->icon('heroicon-o-chart-bar')->color('gray')
                ->visible(fn (): bool => $this->record->isConstruction() && $this->record->hasFinalPlanning())
                ->url(fn (): string => TransProjectHdResource::getUrl('kurva-s', ['record' => $this->record])),
            Action::make('createServiceContract')->label('Buat Kontrak Layanan')->icon('heroicon-o-wrench-screwdriver')
                ->authorize('Create:TransServiceContract')
                ->visible(fn (): bool => $this->record->isSupportService() && $this->record->serviceContract === null
                    && $this->record->status?->code === ProjectStatus::OnProgress->value)
                ->url(fn (): string => TransServiceContractResource::getUrl('create', ['project' => $this->record->getKey()])),
            Action::make('viewServiceContract')->label('Kontrak Layanan')->icon('heroicon-o-wrench-screwdriver')->color('gray')
                ->visible(fn (): bool => $this->record->serviceContract !== null)
                ->url(fn (): string => TransServiceContractResource::getUrl('view', ['record' => $this->record->serviceContract])),
            Action::make('createBast')->label('Buat BAST')->icon('heroicon-o-document-plus')
                ->authorize('Create:TransBast')
                ->visible(fn (): bool => ! $this->record->isSupportService()
                    && $this->record->status?->code !== ProjectStatus::Cancelled->value && ! $this->constructionBastComplete())
                ->url(fn (): string => TransBastResource::getUrl('create', ['project' => $this->record->getKey()])),
        ];
    }

    /**
     * Project Konstruksi Selesai yang setiap tahap BAST-nya (BAST I, BAST II) sudah punya dokumen BAST: tidak ada
     * serah terima tersisa, jadi tombol Buat BAST disembunyikan. Konsultan tetap boleh membuat BAST setelah Selesai.
     */
    private function constructionBastComplete(): bool
    {
        if (! $this->record->isConstruction() || $this->record->status?->code !== ProjectStatus::Completed->value) {
            return false;
        }

        $bastStageIds = $this->record->stages()->whereNull('parent_id')->get(['id', 'work_name'])
            ->filter(fn ($stage): bool => (bool) preg_match('/^BAST\s*I{1,2}$/i', trim((string) $stage->work_name)))
            ->pluck('id');

        return $bastStageIds->isNotEmpty()
            && $bastStageIds->diff($this->record->basts()->whereNotNull('project_dt_id')->pluck('project_dt_id'))->isEmpty();
    }

    /**
     * Planning project Konstruksi (paket B). Null bila bukan Konstruksi atau belum ada.
     */
    private function planning(): ?TransProjectPlanningHd
    {
        if (! $this->record->isConstruction()) {
            return null;
        }

        return $this->record->planning;
    }
}
