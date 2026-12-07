<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\ProjectMonitoringLogType;
use App\Models\TransProjectMonitoring;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MonitoringRelationManager extends RelationManager
{
    protected static string $relationship = 'monitoring';

    protected static ?string $modelLabel = 'log monitoring';

    protected static ?string $title = 'Log Monitoring';

    /**
     * Ringkas dan berukuran tetap walau log banyak: pengguna digabung di bawah waktu, progres di bawah perubahan
     * status, catatan dipotong satu-dua baris (lengkapnya di tooltip), dan daftar dipaginasi.
     */
    public function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(
            fn ($query) => $query->with(['stage' => fn ($stage) => $stage->withTrashed(), 'statusBefore', 'statusAfter', 'createdBy']),
        )->columns([
            TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable()
                ->description(fn (TransProjectMonitoring $record): string => (string) $record->createdBy?->name),
            TextColumn::make('stage.work_name')->label('Tahap')->placeholder('Project')->wrap()->lineClamp(2)->sortable(),
            TextColumn::make('log_type')->label('Jenis')->badge()->color('gray')->sortable()
                ->formatStateUsing(fn (ProjectMonitoringLogType $state): string => $state->label())->visibleFrom('md'),
            TextColumn::make('status_change')->label('Perubahan')
                ->state(fn (TransProjectMonitoring $record): string => $record->statusBefore?->name.' → '.$record->statusAfter?->name)
                ->description(fn (TransProjectMonitoring $record): string => 'Progres '.$record->progress_before.'% → '.$record->progress_after.'%'),
            TextColumn::make('notes')->label('Catatan')->placeholder('—')->wrap()->lineClamp(2)
                ->tooltip(fn (TransProjectMonitoring $record): ?string => mb_strlen((string) $record->notes) > 80 ? $record->notes : null)
                ->extraAttributes(['style' => 'min-width: 16rem; max-width: 28rem;']),
        ])
            ->filters([
                SelectFilter::make('log_type')->label('Jenis')
                    ->options(collect(ProjectMonitoringLogType::cases())->mapWithKeys(fn (ProjectMonitoringLogType $type): array => [$type->value => $type->label()])->all()),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}
