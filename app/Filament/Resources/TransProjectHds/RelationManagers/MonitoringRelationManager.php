<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\ProjectMonitoringLogType;
use App\Models\TransProjectMonitoring;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringRelationManager extends RelationManager
{
    protected static string $relationship = 'monitoring';

    protected static ?string $modelLabel = 'log monitoring';

    protected static ?string $title = 'Log Monitoring';

    public function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(
            fn ($query) => $query->with(['stage' => fn ($stage) => $stage->withTrashed(), 'statusBefore', 'statusAfter']),
        )->columns([
            TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
            TextColumn::make('createdBy.name')->label('Pengguna'),
            TextColumn::make('stage.work_name')->label('Tahap')->placeholder('Project'),
            TextColumn::make('log_type')->label('Jenis Log')->formatStateUsing(fn (ProjectMonitoringLogType $state): string => $state->label()),
            TextColumn::make('status_change')->label('Perubahan Status')
                ->state(fn (TransProjectMonitoring $record): string => $record->statusBefore?->name.' → '.$record->statusAfter?->name),
            TextColumn::make('progress_change')->label('Perubahan Progress')
                ->state(fn (TransProjectMonitoring $record): string => $record->progress_before.'% → '.$record->progress_after.'%'),
            TextColumn::make('notes')->label('Catatan')->wrap(),
        ]);
    }
}
