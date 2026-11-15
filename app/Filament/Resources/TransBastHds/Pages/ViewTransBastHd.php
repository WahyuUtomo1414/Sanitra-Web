<?php

namespace App\Filament\Resources\TransBastHds\Pages;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBastHds\TransBastHdResource;
use App\Services\Bast\BastPdfDataService;
use App\Services\Bast\DeleteBastService;
use App\Services\Bast\UploadSignedBastService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewTransBastHd extends ViewRecord
{
    protected static string $resource = TransBastHdResource::class;

    protected $listeners = ['refresh-page' => '$refresh'];

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('downloadPdf')->label('Download PDF')->icon('heroicon-o-arrow-down-tray')
                ->authorize(fn (): bool => TransBastHdResource::canView($this->record))
                ->visible(fn (): bool => in_array($this->record->status?->code, [BastStatus::Complete->value, BastStatus::Signed->value], true))
                ->action(function (Action $action): ?StreamedResponse {
                    Gate::authorize('view', $this->record);

                    try {
                        $data = app(BastPdfDataService::class)->execute($this->record);
                    } catch (DomainException $exception) {
                        $this->showError($action, $exception);

                        return null;
                    }

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.bast', $data)->setPaper('a4', 'portrait')->output()),
                        str_replace('/', '-', $this->record->code).'.pdf',
                    );
                }),
            Action::make('uploadSigned')->label('Unggah Dokumen Bertanda Tangan')->icon('heroicon-o-arrow-up-tray')
                ->authorize('UploadSigned:TransBastHd')
                ->visible(fn (): bool => $this->record->status?->code === BastStatus::Complete->value)
                ->schema([
                    FileUpload::make('signed_file_path')->label('Dokumen Bertanda Tangan')->required()
                        ->disk('local')->visibility('private')->directory(fn (): string => 'documents/bast/'.$this->record->getKey())
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->preventFilePathTampering(),
                ])->action(function (array $data, Action $action): void {
                    Gate::authorize('view', $this->record);
                    Gate::authorize('UploadSigned:TransBastHd');

                    try {
                        app(UploadSignedBastService::class)->execute($this->record, $data['signed_file_path']);
                    } catch (DomainException $exception) {
                        $this->showError($action, $exception);

                        return;
                    }

                    Notification::make()->title('Dokumen bertanda tangan berhasil diunggah.')->success()->send();
                    $this->redirect(TransBastHdResource::getUrl('view', ['record' => $this->record]));
                }),
            Action::make('deleteDraft')->label('Hapus')->color('danger')->requiresConfirmation()
                ->authorize(fn (): bool => TransBastHdResource::canDelete($this->record))
                ->action(function (Action $action): void {
                    Gate::authorize('delete', $this->record);

                    try {
                        app(DeleteBastService::class)->execute($this->record);
                    } catch (DomainException $exception) {
                        $this->showError($action, $exception);

                        return;
                    }

                    Notification::make()->title('BAST berhasil dihapus.')->success()->send();
                    $this->redirect(TransBastHdResource::getUrl());
                }),
        ];
    }

    private function showError(Action $action, DomainException $exception): void
    {
        Notification::make()->title($exception->getMessage())->danger()->send();
        $action->halt();
    }
}
