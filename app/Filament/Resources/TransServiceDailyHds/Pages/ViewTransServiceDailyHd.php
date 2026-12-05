<?php

namespace App\Filament\Resources\TransServiceDailyHds\Pages;

use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Pages\ServiceDailyReportPage;
use App\Filament\Resources\TransServiceDailyHds\TransServiceDailyHdResource;
use App\Models\TransServiceDailyHd;
use App\Services\ServiceContract\ReviewDailyReportService;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewTransServiceDailyHd extends ViewRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransServiceDailyHdResource::class;

    public function getTitle(): string
    {
        /** @var TransServiceDailyHd $report */
        $report = $this->getRecord();

        return 'LKH '.$report->report_date->locale('id')->translatedFormat('l, d F Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verify')->label('Verifikasi')->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn (): bool => $this->canReview())
                ->requiresConfirmation()
                ->modalDescription('LKH terverifikasi masuk ke Laporan Pemeliharaan periode ini.')
                ->action(function (Action $action): void {
                    abort_unless($this->canReview(), 403);
                    $this->runServiceAction($action, fn () => app(ReviewDailyReportService::class)->verify($this->getRecord()));
                    $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]));
                }),
            Action::make('reject')->label('Tolak')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (): bool => $this->canReview())
                ->modalHeading(fn (): string => 'Tolak LKH · '.$this->getRecord()->report_date->locale('id')->translatedFormat('l, d F Y'))
                ->modalDescription('Operator akan melihat alasan ini, memperbaiki LKH, lalu mengirim ulang.')
                ->modalSubmitActionLabel('Tolak LKH')
                ->schema([Textarea::make('rejected_reason')->label('Alasan Penolakan')->required()])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->canReview(), 403);
                    $this->runServiceAction($action, fn () => app(ReviewDailyReportService::class)->reject($this->getRecord(), $data['rejected_reason']));
                    $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]));
                }),
            Action::make('edit')->label('Ubah LKH')->icon('heroicon-o-pencil-square')->color('gray')
                ->visible(fn (): bool => Gate::allows('Fill:TransServiceDailyHd') && (bool) $this->getRecord()->statusEnum()?->isEditable())
                ->url(fn (): string => ServiceDailyReportPage::getUrl(['report' => $this->getRecord()->getKey()])),
        ];
    }

    private function canReview(): bool
    {
        // Periode yang sudah ditutup mengunci LKH-nya (DailyReportGuard), jadi tombol periksa tidak ditawarkan.
        return Gate::allows('Verify:TransServiceDailyHd')
            && $this->getRecord()->statusEnum() === ServiceDailyStatus::Submitted
            && $this->getRecord()->period?->statusEnum() === ServicePeriodStatus::Running;
    }
}
