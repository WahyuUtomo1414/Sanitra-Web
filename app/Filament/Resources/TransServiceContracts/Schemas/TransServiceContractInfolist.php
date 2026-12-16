<?php

namespace App\Filament\Resources\TransServiceContracts\Schemas;

use App\Enums\ServiceType;
use App\Enums\Status\ServiceContractStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransServiceContract;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class TransServiceContractInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kontrak')
                ->columnSpanFull()
                ->columns(['default' => 2, 'lg' => 3])
                ->schema([
                    TextEntry::make('code')->label('Nomor Kontrak'),
                    TextEntry::make('status.code')->label('Status')->badge()
                        ->formatStateUsing(fn (string $state): string => ServiceContractStatus::from($state)->label())
                        ->color(fn (string $state): string => ServiceContractStatus::from($state)->color()),
                    TextEntry::make('transaction_date')->label('Tanggal Kontrak')->date('d M Y'),
                    TextEntry::make('project.code')->label('Project')
                        ->url(fn (TransServiceContract $record): string => TransProjectHdResource::getUrl('view', ['record' => $record->project_hd_id])),
                    TextEntry::make('project.client.name')->label('Klien'),
                    TextEntry::make('location')->label('Lokasi IPAL'),
                    TextEntry::make('service_type')->label('Jenis Layanan')
                        ->formatStateUsing(fn (ServiceType $state): string => $state->label()),
                    TextEntry::make('service_days')->label('Hari Layanan')
                        ->state(fn (TransServiceContract $record): string => $record->serviceDaysLabel()),
                    TextEntry::make('supervisor.name')->label('Supervisor')->placeholder('-'),
                    TextEntry::make('start_date')->label('Mulai Pelaksanaan')->date('d M Y'),
                    TextEntry::make('end_date')->label('Akhir Pelaksanaan')->date('d M Y'),
                    TextEntry::make('period_count')->label('Jumlah Periode')->suffix(' bulan'),
                    TextEntry::make('project.progress_percentage')->label('Progres')
                        ->formatStateUsing(fn ($state, $record): string => Number::format((float) ($record->project?->displayProgress() ?? $state), maxPrecision: 2, locale: 'id').'%'),
                    TextEntry::make('renewal_reminder_date')->label('Pengingat Perpanjangan')->date('d M Y'),
                    TextEntry::make('renewal_reminded_at')->label('Pengingat Terkirim')->dateTime('d M Y H:i')->placeholder('Belum'),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),
        ]);
    }
}
