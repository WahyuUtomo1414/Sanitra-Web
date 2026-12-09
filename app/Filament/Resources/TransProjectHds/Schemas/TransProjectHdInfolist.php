<?php

namespace App\Filament\Resources\TransProjectHds\Schemas;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransSalesOrderHds\TransSalesOrderHdResource;
use App\Models\TransProjectHd;
use App\Services\Project\BuildStageGanttService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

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
                TextEntry::make('projectType.display_name')->label('Tipe Project'),
                TextEntry::make('picEmployee.name')->label('PIC'),
                TextEntry::make('start_date')->label('Tanggal Mulai')->date('d M Y'),
                TextEntry::make('end_date')->label('Tanggal Selesai')->date('d M Y'),
                TextEntry::make('progress_percentage')->label('Progress')
                    ->formatStateUsing(fn (TransProjectHd $record): string => Number::format($record->displayProgress(), maxPrecision: 2, locale: 'id').'%'),
                TextEntry::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
                TextEntry::make('notes')->label('Catatan')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Ringkasan Konstruksi')->columnSpanFull()
                ->visible(fn (TransProjectHd $record): bool => $record->isConstruction() && $record->planning !== null)
                ->schema([
                    View::make('filament.resources.trans-project-hds.construction-summary')
                        ->viewData(fn (TransProjectHd $record): array => ['summary' => app(BuildStageGanttService::class)->summary($record)]),
                ]),
            Section::make('Jadwal Pelaksanaan (Gantt)')->id('project-gantt')->columnSpanFull()->collapsible()->persistCollapsed()
                ->description('Bar biru = rencana, hijau = realisasi (selesai), kuning = sedang berjalan, merah = ada kendala terbuka.')
                ->visible(fn (TransProjectHd $record): bool => $record->isConstruction() && $record->stages()->exists() && $record->hasFinalPlanning())
                ->schema([
                    View::make('filament.resources.trans-project-hds.gantt')
                        ->viewData(fn (TransProjectHd $record): array => ['gantt' => app(BuildStageGanttService::class)->forProject($record)]),
                ]),
        ]);
    }
}
