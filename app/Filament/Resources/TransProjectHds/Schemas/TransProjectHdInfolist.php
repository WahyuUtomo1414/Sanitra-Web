<?php

namespace App\Filament\Resources\TransProjectHds\Schemas;

use App\Enums\ProjectCategory;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Models\TransProjectHd;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransProjectHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Project')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('code')->label('Nomor Project'),
                TextEntry::make('project_name')->label('Nama Project'),
                TextEntry::make('order.code')->label('Sales Order')->url(fn (TransProjectHd $record): ?string => $record->order && TransSalesOrderHdResource::canView($record->order)
                    ? TransSalesOrderHdResource::getUrl('view', ['record' => $record->order])
                    : null),
                TextEntry::make('client.name')->label('Klien'),
                TextEntry::make('company.legal_name')->label('Perusahaan'),
                TextEntry::make('projectType.name')->label('Tipe Project'),
                TextEntry::make('projectType.category')->label('Kategori')
                    ->formatStateUsing(fn (?ProjectCategory $state): string => $state?->label() ?? '—')
                    ->placeholder('—'),
                TextEntry::make('picEmployee.name')->label('PIC'),
                TextEntry::make('start_date')->label('Tanggal Mulai')->date('d M Y'),
                TextEntry::make('end_date')->label('Tanggal Selesai')->date('d M Y'),
                TextEntry::make('progress_percentage')->label('Progress')->suffix('%'),
                TextEntry::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
                TextEntry::make('notes')->label('Catatan')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
