<?php

namespace App\Filament\Resources\TransSalesQuotationHds\Pages;

use App\Enums\RoleName;
use App\Enums\Status\QuotationStatus;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Filament\Resources\TransSalesQuotationHds\TransSalesQuotationHdResource;
use App\Services\Quotation\ApproveQuotationService;
use App\Services\Quotation\QuotationPdfDataService;
use App\Services\Quotation\QuotationReadinessService;
use App\Services\Quotation\RejectQuotationService;
use App\Services\Quotation\ReviseQuotationService;
use App\Services\Quotation\SendQuotationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewTransSalesQuotationHd extends ViewRecord
{
    protected static string $resource = TransSalesQuotationHdResource::class;

    public function getSubheading(): ?string
    {
        if ($this->record->status?->code !== QuotationStatus::Draft->value) {
            return null;
        }

        $missingRequirement = app(QuotationReadinessService::class)->missingRequirement($this->record);

        return $missingRequirement ? 'Lengkapi quotation sebelum dikirim: '.$missingRequirement : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewOrder')
                ->label(fn (): string => 'Lihat Sales Order '.$this->record->order?->code)
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => $this->record->order !== null && TransSalesOrderHdResource::canView($this->record->order))
                ->url(fn (): ?string => $this->record->order ? TransSalesOrderHdResource::getUrl('view', ['record' => $this->record->order]) : null),
            EditAction::make()
                ->label('Ubah Detail')
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => $this->record->status?->code === QuotationStatus::Draft->value),
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => $this->record->status?->code !== QuotationStatus::Draft->value
                    || $this->isDraftReady())
                ->action(function () {
                    $pdfData = app(QuotationPdfDataService::class)->execute($this->record);

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.quotation', $pdfData)->setPaper('a4', 'portrait')->output()),
                        str_replace('/', '-', $this->record->code).'.pdf',
                    );
                }),
            Action::make('send')
                ->label('Kirim Penawaran')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->visible(fn (): bool => $this->isDraftReady()
                    && $this->canRunQuotationAction('Send:TransSalesQuotationHd'))
                ->requiresConfirmation()
                ->modalHeading('Kirim penawaran?')
                ->modalDescription('Status akan berubah menjadi Dikirim. Detail penawaran tidak dapat diedit sampai dikembalikan ke Draft.')
                ->modalSubmitActionLabel('Ya, kirim')
                ->action(function (): void {
                    $this->authorizeQuotationAction('Send:TransSalesQuotationHd');
                    app(SendQuotationService::class)->execute($this->record);
                })
                ->successNotificationTitle('Quotation dikirim.')
                ->successRedirectUrl(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record])),
            Action::make('approve')
                ->label('Setujui Penawaran')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->status?->code === QuotationStatus::Sent->value
                    && $this->canRunQuotationAction('Approve:TransSalesQuotationHd'))
                ->requiresConfirmation()
                ->modalHeading('Setujui penawaran?')
                ->modalDescription('Sales Order akan dibuat dan quotation akan terkunci.')
                ->modalSubmitActionLabel('Ya, setujui')
                ->action(function (): void {
                    $this->authorizeQuotationAction('Approve:TransSalesQuotationHd');
                    app(ApproveQuotationService::class)->execute($this->record);
                })
                ->successNotificationTitle('Quotation disetujui dan Sales Order dibuat.')
                ->successRedirectUrl(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record])),
            Action::make('revise')
                ->label('Revisi')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->visible(fn (): bool => $this->record->status?->code === QuotationStatus::Sent->value
                    && $this->canRunQuotationAction('Revise:TransSalesQuotationHd'))
                ->requiresConfirmation()
                ->modalHeading('Kembalikan ke Draft?')
                ->modalDescription('Penawaran dapat diedit kembali setelah status berubah menjadi Draft.')
                ->modalSubmitActionLabel('Ya, revisi')
                ->action(function (): void {
                    $this->authorizeQuotationAction('Revise:TransSalesQuotationHd');
                    app(ReviseQuotationService::class)->execute($this->record);
                })
                ->successNotificationTitle('Quotation kembali ke Draft.')
                ->successRedirectUrl(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record])),
            Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->outlined()
                ->visible(fn (): bool => $this->record->status?->code === QuotationStatus::Sent->value
                    && $this->canRunQuotationAction('Reject:TransSalesQuotationHd'))
                ->requiresConfirmation()
                ->modalHeading('Tolak penawaran?')
                ->modalDescription('Status penawaran akan berubah menjadi Ditolak.')
                ->modalSubmitActionLabel('Ya, tolak')
                ->action(function (): void {
                    $this->authorizeQuotationAction('Reject:TransSalesQuotationHd');
                    app(RejectQuotationService::class)->execute($this->record);
                })
                ->successNotificationTitle('Quotation ditolak.')
                ->successRedirectUrl(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record])),
        ];
    }

    private function isDraftReady(): bool
    {
        return $this->record->status?->code === QuotationStatus::Draft->value
            && app(QuotationReadinessService::class)->isReady($this->record);
    }

    private function canRunQuotationAction(string $permission): bool
    {
        return (auth()->user()?->hasAnyRole([RoleName::Marketing->value, RoleName::SuperAdmin->value]) ?? false)
            && Gate::allows($permission);
    }

    private function authorizeQuotationAction(string $permission): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole([RoleName::Marketing->value, RoleName::SuperAdmin->value]),
            403,
        );
        Gate::authorize($permission);
    }
}
