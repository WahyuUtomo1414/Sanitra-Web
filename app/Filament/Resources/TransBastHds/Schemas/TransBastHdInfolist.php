<?php

namespace App\Filament\Resources\TransBastHds\Schemas;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransBastHd;
use App\Models\TransProjectHd;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class TransBastHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi BAST')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('code')->label('Nomor BAST'),
                TextEntry::make('transaction_date')->label('Tanggal')->date('d M Y'),
                TextEntry::make('reference.code')->label('Project')
                    ->formatStateUsing(fn (string $state, TransBastHd $record): string => $state.' · '.$record->reference?->project_name)
                    ->url(fn (TransBastHd $record): ?string => $record->reference instanceof TransProjectHd
                        && TransProjectHdResource::canView($record->reference)
                            ? TransProjectHdResource::getUrl('view', ['record' => $record->reference])
                            : null),
                TextEntry::make('client.name')->label('Klien'),
                TextEntry::make('template.name')->label('Template BAST'),
                TextEntry::make('template.document_title')->label('Judul Dokumen'),
                TextEntry::make('handoverBy.name')->label('Pihak yang Menyerahkan'),
                TextEntry::make('receiver_name')->label('Nama Penerima'),
                TextEntry::make('receiver_position')->label('Jabatan Penerima'),
                TextEntry::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                    ->color(fn (string $state): string => BastStatus::from($state)->color()),
                TextEntry::make('signed_file_path')->label('Dokumen Bertanda Tangan')
                    ->visible(fn (TransBastHd $record): bool => filled($record->signed_file_path))
                    ->formatStateUsing(fn (): string => 'Unduh Dokumen Bertanda Tangan')
                    ->url(fn (TransBastHd $record): ?string => dirname((string) $record->signed_file_path) === 'documents/bast/'.$record->id
                        ? Storage::disk('local')->temporaryUrl($record->signed_file_path, now()->addMinutes(5), ['Content-Disposition' => 'attachment'])
                        : null)->openUrlInNewTab(),
                TextEntry::make('notes')->label('Catatan')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
