<?php

namespace App\Filament\Resources\TransServiceDailyHds\Schemas;

use App\Enums\ServiceCondition;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceDailyDt;
use App\Models\TransServiceDailyHd;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class TransServiceDailyHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Lembar Kerja Harian')
                ->columnSpanFull()
                ->columns(['default' => 2, 'lg' => 3])
                ->schema([
                    TextEntry::make('contract.location')->label('Lokasi'),
                    TextEntry::make('report_date')->label('Hari / Tanggal')
                        ->formatStateUsing(fn (TransServiceDailyHd $record): string => $record->report_date->locale('id')->translatedFormat('l, d F Y')),
                    TextEntry::make('status.code')->label('Status')->badge()
                        ->formatStateUsing(fn (string $state): string => ServiceDailyStatus::from($state)->label())
                        ->color(fn (string $state): string => ServiceDailyStatus::from($state)->color()),
                    TextEntry::make('contract.code')->label('Kontrak')
                        ->url(fn (TransServiceDailyHd $record): string => TransServiceContractResource::getUrl('view', ['record' => $record->contract_id])),
                    TextEntry::make('contract.project.client.name')->label('Klien'),
                    TextEntry::make('operator.name')->label('Dikerjakan Oleh'),
                    TextEntry::make('submitted_at')->label('Dikirim')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('verifiedBy.name')->label('Diperiksa Oleh')->placeholder('-')
                        ->hidden(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('verified_at')->label('Diperiksa Pada')->dateTime('d M Y H:i')->placeholder('-')
                        ->hidden(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('rejectedBy.name')->label('Ditolak Oleh')->placeholder('-')
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('rejected_at')->label('Ditolak Pada')->dateTime('d M Y H:i')->placeholder('-')
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected),
                    TextEntry::make('rejected_reason')->label('Alasan Penolakan')->color('danger')->columnSpanFull()
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->statusEnum() === ServiceDailyStatus::Rejected && filled($record->rejected_reason)),
                    TextEntry::make('period_locked')->label('Periode Layanan')->color('warning')->columnSpanFull()
                        ->state(fn (TransServiceDailyHd $record): string => sprintf('Periode %s sudah ditutup. LKH ini terkunci dan tidak dapat diperiksa atau diubah lagi.', $record->period?->label()))
                        ->visible(fn (TransServiceDailyHd $record): bool => $record->period?->statusEnum() === ServicePeriodStatus::Closed),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),

            Section::make('Pekerjaan')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('details')
                        ->label('Pekerjaan')
                        ->hiddenLabel()
                        // Di HP tabel ditumpuk per baris, jadi dibuat 3 kolom berlabel: grup di bawah nama pekerjaan,
                        // kondisi dan status digabung dalam satu badge Hasil.
                        ->table([
                            RepeatableEntry\TableColumn::make('Pekerjaan'),
                            RepeatableEntry\TableColumn::make('Hasil'),
                            RepeatableEntry\TableColumn::make('Keterangan'),
                        ])
                        ->schema([
                            TextEntry::make('task_name')->label('Pekerjaan')
                                ->belowContent(fn (TransServiceDailyDt $record): string => $record->section->value.' · '.($record->group_name ?? 'Lain-lain')),
                            TextEntry::make('condition')->label('Hasil')->badge()->placeholder('Belum diisi')
                                ->formatStateUsing(fn (?ServiceCondition $state, TransServiceDailyDt $record): string => collect([
                                    $state?->label(),
                                    $record->work_status?->label(),
                                ])->filter()->implode(' · ') ?: 'Belum diisi')
                                ->color(fn (?ServiceCondition $state): string => match ($state) {
                                    ServiceCondition::Normal => 'success',
                                    ServiceCondition::Kurang => 'warning',
                                    ServiceCondition::Rusak => 'danger',
                                    default => 'gray',
                                }),
                            TextEntry::make('remarks')->label('Keterangan')->placeholder('-'),
                        ]),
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
