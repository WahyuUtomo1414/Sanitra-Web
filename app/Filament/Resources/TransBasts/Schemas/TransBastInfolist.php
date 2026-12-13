<?php

namespace App\Filament\Resources\TransBasts\Schemas;

use App\Enums\BastAnswer;
use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransBast;
use App\Models\TransBastDt;
use App\Models\TransProjectHd;
use App\Services\Bast\BastDocument;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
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
                TextEntry::make('stage.work_name')->label('Tahap Pekerjaan')->placeholder('Seluruh project'),
                TextEntry::make('template.name')->label('Template')->placeholder('Tanpa template'),
                TextEntry::make('document_title')->label('Judul Dokumen')->placeholder('Berita Acara Serah Terima Pekerjaan'),
                TextEntry::make('work_name')->label('Nama Pekerjaan')->columnSpanFull(),
                TextEntry::make('period_start')->label('Periode Mulai')->date('d M Y')->placeholder('—'),
                TextEntry::make('period_end')->label('Periode Selesai')->date('d M Y')->placeholder('—'),
                TextEntry::make('work_report')->label('Laporan Pekerjaan')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Butir Pemeriksaan')->columnSpanFull()
                ->visible(fn (TransBast $record): bool => $record->items()->exists())
                ->schema([
                    RepeatableEntry::make('items')->hiddenLabel()
                        ->table([
                            RepeatableEntry\TableColumn::make('No')->width('56px')->alignment(Alignment::Center),
                            RepeatableEntry\TableColumn::make('Butir Pemeriksaan'),
                            RepeatableEntry\TableColumn::make('Jawaban')->width('120px'),
                            RepeatableEntry\TableColumn::make('Catatan')->width('28%'),
                            RepeatableEntry\TableColumn::make('Foto')->width('110px'),
                        ])
                        ->schema([
                            TextEntry::make('sequence')->alignment(Alignment::Center),
                            TextEntry::make('question')
                                ->formatStateUsing(fn (string $state, TransBastDt $record): string => $state.($record->is_required ? ' *' : '')),
                            TextEntry::make('answer')->badge()->placeholder('Belum diisi')
                                ->formatStateUsing(fn (BastAnswer $state): string => $state->label())
                                ->color(fn (BastAnswer $state): string => $state === BastAnswer::Ya ? 'success' : 'danger'),
                            TextEntry::make('notes')->placeholder('-'),
                            TextEntry::make('photo_path')->placeholder('-')
                                ->formatStateUsing(fn (): string => 'Lihat foto')
                                ->url(fn (TransBastDt $record): ?string => filled($record->photo_path)
                                    && dirname($record->photo_path) === BastDocument::photoDirectory($record->bast)
                                        ? Storage::disk('local')->temporaryUrl($record->photo_path, now()->addMinutes(5))
                                        : null)->openUrlInNewTab(),
                        ]),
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
