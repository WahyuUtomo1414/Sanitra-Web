<?php

namespace App\Filament\Resources\TransServiceDailyHds\Schemas;

use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceDailyHd;
use App\Services\ServiceContract\BuildDailyReportSheetService;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class TransServiceDailyHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Info Dokumen')
                ->columnSpanFull()
                ->compact()
                ->columns(['default' => 2, 'lg' => 4])
                ->schema([
                    TextEntry::make('status.code')->label('Status')->badge()
                        ->formatStateUsing(fn (TransServiceDailyHd $record): string => $record->statusLabel())
                        ->color(fn (TransServiceDailyHd $record): string => $record->statusColor()),
                    TextEntry::make('contract.code')->label('Kontrak')
                        ->url(fn (TransServiceDailyHd $record): string => TransServiceContractResource::getUrl('view', ['record' => $record->contract_id])),
                    TextEntry::make('contract.project.client.name')->label('Klien'),
                    TextEntry::make('submitted_at')->label('Dikirim')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('rejectedBy.name')->label('Ditolak Oleh')->placeholder('-')
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('rejected_at')->label('Ditolak Pada')->dateTime('d M Y H:i')->placeholder('-')
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('rejected_reason')->label('Alasan Penolakan')->color('danger')->columnSpanFull()
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected && filled($record->rejected_reason)),
                    TextEntry::make('period_locked')->label('Periode Layanan')->color('warning')->columnSpanFull()
                        ->state(fn (TransServiceDailyHd $record): string => sprintf('Periode %s sudah ditutup. LKH ini terkunci dan tidak dapat diperiksa atau diubah lagi.', $record->period?->label()))
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->period?->statusEnum() === ServicePeriodStatus::Closed),
                ]),

            // Isi LKH ditampilkan seperti lembar kertas Sanitra; di HP berubah jadi kartu per grup.
            Section::make()
                ->columnSpanFull()
                ->schema([
                    View::make('filament.resources.trans-service-daily-hds.sheet')
                        ->viewData(function (TransServiceDailyHd $record): array {
                            $record->loadMissing(['details', 'contract', 'operator', 'verifiedBy']);
                            $sheet = app(BuildDailyReportSheetService::class);

                            return ['report' => $record, 'sections' => $sheet->sections($record), 'summary' => $sheet->summary($record)];
                        }),
                ]),

            Section::make('Lampiran')
                ->columnSpanFull()
                ->visible(fn (TransServiceDailyHd $record): bool => $record->documents()->exists())
                ->schema([
                    RepeatableEntry::make('documents')
                        ->label('Dokumen')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('name')->label('Nama Berkas')->hiddenLabel()
                                ->url(fn ($record): string => Storage::disk('local')->temporaryUrl($record->file_path, now()->addMinutes(5)), shouldOpenInNewTab: true),
                        ])
                        ->grid(3),
                ]),
        ]);
    }
}
