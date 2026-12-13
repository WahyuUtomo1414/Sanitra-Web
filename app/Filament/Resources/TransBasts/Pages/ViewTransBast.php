<?php

namespace App\Filament\Resources\TransBasts\Pages;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Services\Bast\BastPdfDataService;
use App\Services\Bast\DeleteBastService;
use App\Services\Bast\UploadSignedBastService;
use App\Traits\NotifiesServiceErrors;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewTransBast extends ViewRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransBastResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->visible(fn (): bool => TransBastResource::canEdit($this->record)),
            Action::make('downloadPdf')->label('Download PDF')->icon('heroicon-o-document-arrow-down')
                ->color('gray')->outlined()
                ->visible(fn (): bool => $this->record->status?->code !== BastStatus::Draft->value)
                ->action(function (Action $action) {
                    Gate::authorize('view', $this->record);
                    $data = $this->runServiceAction($action, fn (): array => app(BastPdfDataService::class)->execute($this->record));

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.bast', $data)->setPaper('a4', 'portrait')->output()),
                        str_replace('/', '-', $this->record->code).'.pdf',
                    );
                }),
            Action::make('printForm')->label('Cetak Form Isian')->icon('heroicon-o-printer')
                ->color('gray')->outlined()
                ->tooltip('Form kosong untuk diisi tangan di lapangan; jawaban lalu dimasukkan lewat Ubah.')
                ->visible(fn (): bool => $this->record->status?->code !== BastStatus::Signed->value && $this->record->items()->exists())
                ->action(function (Action $action) {
                    Gate::authorize('view', $this->record);
                    $data = $this->runServiceAction($action, fn (): array => app(BastPdfDataService::class)->form($this->record));

                    return response()->streamDownload(
                        fn () => print (Pdf::loadView('pdf.bast', $data)->setPaper('a4', 'portrait')->output()),
                        'Form-'.str_replace('/', '-', $this->record->code).'.pdf',
                    );
                }),
            Action::make('uploadSigned')->label('Unggah Dokumen Bertanda Tangan')->icon('heroicon-o-arrow-up-tray')
                ->authorize('UploadSigned:TransBast')
                ->visible(fn (): bool => $this->record->status?->code === BastStatus::Complete->value)
                ->modalDescription('Setelah diunggah, BAST berstatus Ditandatangani dan tidak dapat diubah lagi.')
                ->schema([
                    FileUpload::make('signed_file_path')->label('Dokumen Bertanda Tangan')->required()
                        ->disk('local')->visibility('private')->directory(fn (): string => 'documents/bast/'.$this->record->getKey())
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->preventFilePathTampering(),
                ])->action(function (array $data, Action $action): void {
                    Gate::authorize('UploadSigned:TransBast');
                    $this->runServiceAction($action, fn () => app(UploadSignedBastService::class)->execute($this->record, $data['signed_file_path']));

                    Notification::make()->title('Dokumen bertanda tangan berhasil diunggah.')->success()->send();
                    $this->redirect(TransBastResource::getUrl('view', ['record' => $this->record]));
                }),
            Action::make('deleteDraft')->label('Hapus')->color('danger')->requiresConfirmation()
                ->authorize(fn (): bool => TransBastResource::canDelete($this->record))
                ->action(function (Action $action): void {
                    Gate::authorize('delete', $this->record);
                    $this->runServiceAction($action, fn () => app(DeleteBastService::class)->execute($this->record));

                    Notification::make()->title('BAST berhasil dihapus.')->success()->send();
                    $this->redirect(TransBastResource::getUrl());
                }),
        ];
    }
}
