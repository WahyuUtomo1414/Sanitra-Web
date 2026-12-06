<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Services\Project\ProjectCompanyScope;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * Teknis: project yang sedang berjalan atau terkendala, tenggat terdekat di atas.
 */
class ActiveProjectsTable extends TableWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Teknis->value) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Project Berjalan')
            ->query(fn (): Builder => ProjectCompanyScope::apply(TransProjectHd::query())
                ->whereHas('status', fn (Builder $query): Builder => $query
                    ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))
                ->with(['client', 'projectType', 'status']))
            ->defaultSort('end_date')
            ->columns([
                TextColumn::make('code')->label('Project'),
                TextColumn::make('project_name')->label('Nama Project')->wrap(),
                TextColumn::make('client.name')->label('Klien'),
                TextColumn::make('projectType.display_name')->label('Tipe'),
                TextColumn::make('progress_percentage')->label('Progress')
                    ->formatStateUsing(fn (TransProjectHd $record): string => Number::format($record->displayProgress(), maxPrecision: 2, locale: 'id').'%'),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
                TextColumn::make('end_date')->label('Target Selesai')->date('d M Y')
                    ->color(fn (TransProjectHd $record): ?string => $record->end_date?->isPast() ? 'danger' : null),
            ])
            ->recordUrl(fn (TransProjectHd $record): string => TransProjectHdResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada project yang sedang berjalan');
    }
}
