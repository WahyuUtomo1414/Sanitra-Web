<?php

namespace App\Filament\Client\Resources\Projects\Schemas;

use App\Enums\Status\ProjectStatus;
use App\Filament\Client\Widgets\ClientProjectSCurveChart;
use App\Models\TransProjectHd;
use App\Services\Client\BuildClientPortalProjectService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

/**
 * Infolist Portal Client, ditulis terpisah dari TransProjectHdInfolist agar field internal (SO, perusahaan,
 * catatan, termin, kendala) tidak ikut tampil saat infolist internal berubah. PIC: hanya nama (usulan Q2);
 * tanpa data keuangan (usulan Q1).
 */
class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $portal = fn (): BuildClientPortalProjectService => app(BuildClientPortalProjectService::class);

        return $schema->components([
            Section::make('Informasi Project')->columnSpanFull()->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('code')->label('Nomor Project'),
                TextEntry::make('project_name')->label('Nama Project'),
                TextEntry::make('projectType.category')->label('Tipe')
                    ->formatStateUsing(fn (TransProjectHd $record): string => (string) $record->projectType?->category?->label()),
                TextEntry::make('picEmployee.name')->label('PIC Sanitra')->placeholder('—'),
                TextEntry::make('start_date')->label('Tanggal Mulai')->date('d M Y'),
                TextEntry::make('end_date')->label('Tanggal Selesai')->date('d M Y'),
                TextEntry::make('progress_exact')->label('Progres')
                    ->formatStateUsing(fn (TransProjectHd $record): string => Number::format($record->displayProgress(), maxPrecision: 2, locale: 'id').'%'),
                TextEntry::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
            ]),
            Section::make('Ringkasan Kurva S')->columnSpanFull()
                ->visible(fn (TransProjectHd $record): bool => $record->isConstruction() && $record->hasFinalPlanning())
                ->schema([
                    View::make('filament.client.project-s-curve-summary')
                        ->viewData(fn (TransProjectHd $record): array => ['summary' => $portal()->sCurveSummary($record)]),
                    Livewire::make(ClientProjectSCurveChart::class, fn (TransProjectHd $record): array => ['record' => $record])
                        ->key('portal-s-curve-chart'),
                ]),
            Section::make('Jadwal Pelaksanaan (Gantt)')->id('project-gantt')->columnSpanFull()->collapsible()
                ->description('Bar biru = rencana, hijau = realisasi (selesai), kuning = sedang berjalan. Geser ke samping untuk melihat seluruh jadwal.')
                ->visible(fn (TransProjectHd $record): bool => $record->isConstruction())
                ->schema([
                    View::make('filament.client.project-gantt')
                        ->viewData(fn (TransProjectHd $record): array => ['gantt' => $portal()->gantt($record)]),
                ]),
            Section::make('Tahap Pekerjaan')->columnSpanFull()->collapsible()
                ->schema([
                    View::make('filament.client.project-stages')
                        ->viewData(fn (TransProjectHd $record): array => ['stages' => $portal()->stages($record)]),
                ]),
            Section::make('Dokumen BAST')->id('project-documents')->columnSpanFull()
                ->schema([
                    View::make('filament.client.project-documents')
                        ->viewData(fn (TransProjectHd $record): array => ['basts' => $portal()->signedBasts($record)]),
                ]),
        ]);
    }
}
