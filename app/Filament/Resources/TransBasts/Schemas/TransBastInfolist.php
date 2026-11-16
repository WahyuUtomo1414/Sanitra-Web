<?php

namespace App\Filament\Resources\TransBasts\Schemas;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class TransBastInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi BAST')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('code')->label('Nomor BAST'),
                TextEntry::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                    ->color(fn (string $state): string => BastStatus::from($state)->color()),
                TextEntry::make('transaction_date')->label('Tanggal')->date('d M Y'),
                TextEntry::make('place')->label('Tempat'),
                TextEntry::make('reference.code')->label('Project')
                    ->formatStateUsing(fn (string $state, TransBast $record): string => $state.' · '.$record->reference?->project_name)
                    ->url(fn (TransBast $record): ?string => $record->reference instanceof TransProjectHd
                        && TransProjectHdResource::canView($record->reference)
                            ? TransProjectHdResource::getUrl('view', ['record' => $record->reference])
                            : null),
                TextEntry::make('stage.work_name')->label('Tahap Project')->placeholder('Seluruh project'),
                TextEntry::make('work_name')->label('Nama Pekerjaan')->columnSpanFull(),
                TextEntry::make('period_start')->label('Periode Mulai')->date('d M Y')->placeholder('—'),
                TextEntry::make('period_end')->label('Periode Selesai')->date('d M Y')->placeholder('—'),
                TextEntry::make('work_report')->label('Laporan Pekerjaan')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Para Pihak')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('handoverBy.name')->label('Pihak yang Menyerahkan'),
                TextEntry::make('client.name')->label('Klien'),
                TextEntry::make('receiver_name')->label('Nama Penerima'),
                TextEntry::make('receiver_position')->label('Jabatan Penerima')->placeholder('—'),
                TextEntry::make('signed_file_path')->label('Dokumen Bertanda Tangan')
                    ->visible(fn (TransBast $record): bool => filled($record->signed_file_path))
                    ->formatStateUsing(fn (): string => 'Unduh Dokumen Bertanda Tangan')
                    ->url(fn (TransBast $record): ?string => dirname((string) $record->signed_file_path) === 'documents/bast/'.$record->id
                        ? Storage::disk('local')->temporaryUrl($record->signed_file_path, now()->addMinutes(5), ['Content-Disposition' => 'attachment'])
                        : null)->openUrlInNewTab(),
                TextEntry::make('notes')->label('Catatan')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
