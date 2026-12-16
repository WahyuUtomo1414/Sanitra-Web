<?php

namespace App\Filament\Resources\TransServiceContracts\RelationManagers;

use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServicePeriod;
use App\Services\ServiceContract\BuildMaintenanceReportService;
use App\Services\ServiceContract\CloseServicePeriodService;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PeriodsRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'periods';

    protected static ?string $modelLabel = 'periode';

    protected static ?string $title = 'Periode Layanan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            // Label pembayaran dan jumlah LKH terverifikasi dihitung dari data yang dimuat sekali per halaman.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['term.status', 'term.invoiceDetails.invoice.status'])
                ->withCount(['dailyReports as verified_reports_count' => fn (Builder $reports): Builder => $reports->whereHas('status', fn (Builder $status): Builder => $status
                    ->where('type', ServiceDailyStatus::type()->value)
                    ->where('code', ServiceDailyStatus::Verified->value))]))
            ->defaultSort('period_no')
            ->paginated([12, 24, 'all'])
            ->defaultPaginationPageOption(12)
            ->columns([
                TextColumn::make('period_no')->label('No')->visibleFrom('md'),
                TextColumn::make('start_date')->label('Bulan')
                    ->formatStateUsing(fn (TransServicePeriod $record): string => $record->label()),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ServicePeriodStatus::from($state)->label())
                    ->color(fn (string $state): string => ServicePeriodStatus::from($state)->color()),
                TextColumn::make('payment')->label('Status Bayar')->badge()
                    ->state(fn (TransServicePeriod $record): string => $record->paymentLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'Lunas' => 'success',
                        'Belum Dibayar' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('term.term_name')->label('Termin')->visibleFrom('lg'),
                TextColumn::make('daily_progress')->label('LKH Terverifikasi')->visibleFrom('md')
                    ->state(fn (TransServicePeriod $record): string => $this->dailyProgress($record)),
                TextColumn::make('closed_at')->label('Ditutup')->dateTime('d M Y H:i')->placeholder('-')->visibleFrom('lg'),
            ])
            ->recordActions([
                Action::make('viewReport')->label('Lihat Laporan')->icon('heroicon-o-document-text')->color('gray')
                    ->visible(fn (TransServicePeriod $record): bool => $record->statusEnum() !== ServicePeriodStatus::Scheduled)
                    ->url(fn (TransServicePeriod $record): string => TransServiceContractResource::getUrl('maintenance-report', [
                        'record' => $this->getOwnerRecord(),
                        'period' => $record,
                    ])),
                Action::make('printReport')->label('Cetak Laporan')->icon('heroicon-o-printer')->color('gray')->iconButton()->tooltip('Cetak Laporan (PDF)')
                    ->visible(fn (TransServicePeriod $record): bool => $record->statusEnum() !== ServicePeriodStatus::Scheduled)
                    ->action(function (TransServicePeriod $record, Action $action) {
                        Gate::authorize('view', $this->getOwnerRecord());

                        return $this->runServiceAction($action, fn () => app(BuildMaintenanceReportService::class)->download($record));
                    }),
                Action::make('closePeriod')->label('Tutup Periode')->icon('heroicon-o-lock-closed')
                    ->visible(fn (TransServicePeriod $record): bool => Gate::allows('ClosePeriod:TransServiceContract')
                        && $record->statusEnum() === ServicePeriodStatus::Running)
                    ->disabled(fn (TransServicePeriod $record): bool => ! $record->end_date->lt(today()))
                    ->tooltip(fn (TransServicePeriod $record): ?string => ! $record->end_date->lt(today())
                        ? 'Periode dapat ditutup mulai '.$record->end_date->addDay()->locale('id')->translatedFormat('d F Y').'.'
                        : null)
                    ->modalHeading(fn (TransServicePeriod $record): string => 'Tutup Periode · '.$record->start_date->locale('id')->translatedFormat('F Y'))
                    ->modalSubmitActionLabel('Tutup Periode')
                    ->modalDescription(function (TransServicePeriod $record): string {
                        $description = 'Unggah Laporan Pemeliharaan yang sudah ditandatangani Operator, Supervisor, dan pelanggan. LKH periode ini akan dikunci.';
                        $unverified = $record->unverifiedDailyReportCount();

                        return $unverified === 0 ? $description : $description.' '.sprintf(
                            'Perhatian: masih ada %d LKH yang belum diverifikasi Supervisor. LKH tersebut tidak masuk Laporan Pemeliharaan dan tidak dapat diverifikasi lagi setelah periode ditutup.',
                            $unverified,
                        );
                    })
                    ->schema(fn (TransServicePeriod $record): array => [
                        FileUpload::make('signed_file_path')->label('Laporan Bertanda Tangan')->required()
                            ->disk('local')->visibility('private')->directory(CloseServicePeriodService::storageDirectory($record))
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->preventFilePathTampering(),
                        TextInput::make('customer_signer_name')->label('Nama Pelanggan (Mengetahui)')->maxLength(128),
                        TextInput::make('customer_signer_position')->label('Jabatan Pelanggan')->maxLength(128),
                        Textarea::make('notes')->label('Catatan'),
                    ])
                    ->action(function (TransServicePeriod $record, array $data, Action $action): void {
                        Gate::authorize('ClosePeriod:TransServiceContract');
                        $this->runServiceAction($action, fn () => app(CloseServicePeriodService::class)->execute($record, $data['signed_file_path'], $data));
                    }),
                Action::make('downloadSigned')->label('Laporan Bertanda Tangan')->icon('heroicon-o-arrow-down-tray')->color('gray')->iconButton()->tooltip('Unduh Laporan Bertanda Tangan')
                    ->visible(fn (TransServicePeriod $record): bool => filled($record->signed_file_path))
                    ->url(fn (TransServicePeriod $record): ?string => dirname((string) $record->signed_file_path) === CloseServicePeriodService::storageDirectory($record)
                        ? Storage::disk('local')->temporaryUrl($record->signed_file_path, now()->addMinutes(5), ['Content-Disposition' => 'attachment'])
                        : null, shouldOpenInNewTab: true),
            ]);
    }

    private function dailyProgress(TransServicePeriod $period): string
    {
        $contract = $this->getOwnerRecord();
        $serviceDays = 0;
        for ($date = $period->start_date->copy(); $date->lte($period->end_date); $date->addDay()) {
            $serviceDays += $contract->isServiceDay($date) ? 1 : 0;
        }

        $verified = $period->verified_reports_count ?? $period->dailyReports()->whereHas('status', fn ($query) => $query
            ->where('type', ServiceDailyStatus::type()->value)
            ->where('code', ServiceDailyStatus::Verified->value))->count();

        return $verified.' / '.$serviceDays;
    }
}
