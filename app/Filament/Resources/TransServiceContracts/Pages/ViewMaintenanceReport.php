<?php

namespace App\Filament\Resources\TransServiceContracts\Pages;

use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceContract;
use App\Models\TransServicePeriod;
use App\Services\ServiceContract\BuildMaintenanceReportService;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

/**
 * Laporan Pemeliharaan satu periode ditampilkan di layar dengan isi yang sama dengan PDF Cetak Laporan
 * (BuildMaintenanceReportService): tabel pekerjaan × tanggal, catatan kondisi Kurang / Rusak, dan tanda tangan.
 */
class ViewMaintenanceReport extends Page
{
    use InteractsWithRecord;
    use NotifiesServiceErrors;

    protected static string $resource = TransServiceContractResource::class;

    public TransServicePeriod $period;

    /** @var array<string, mixed>|null */
    private ?array $reportCache = null;

    /** Livewire mengikat {period} ke model lewat properti $period; periode wajib milik kontrak di URL. */
    public function mount(int|string $record, TransServicePeriod $period): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('view', $this->contract());

        abort_unless((int) $period->contract_id === (int) $this->contract()->getKey(), 404);
        abort_if($period->statusEnum() === ServicePeriodStatus::Scheduled, 404);
        $this->period = $period;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Laporan Pemeliharaan '.$this->period->label();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->contract()->code.' · '.$this->contract()->project?->client?->name;
    }

    public function getBreadcrumb(): string
    {
        return 'Laporan Pemeliharaan';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.resources.trans-service-contracts.maintenance-report')
                ->viewData(['report' => $this->report()]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToContract')->label('Kembali ke Kontrak')->color('gray')
                ->url(fn (): string => TransServiceContractResource::getUrl('view', ['record' => $this->contract()])),
            Action::make('downloadReportPdf')->label('Cetak PDF')->icon('heroicon-o-printer')
                ->action(function (Action $action) {
                    Gate::authorize('view', $this->contract());

                    return $this->runServiceAction($action, fn () => app(BuildMaintenanceReportService::class)->download($this->period));
                }),
        ];
    }

    /** @return array<string, mixed> */
    private function report(): array
    {
        return $this->reportCache ??= app(BuildMaintenanceReportService::class)->execute($this->period);
    }

    private function contract(): TransServiceContract
    {
        /** @var TransServiceContract */
        return $this->getRecord();
    }
}
