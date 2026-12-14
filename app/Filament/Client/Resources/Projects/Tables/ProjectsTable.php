<?php

namespace App\Filament\Client\Resources\Projects\Tables;

use App\Enums\ProjectCategory;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectHd;
use App\Services\Client\ClientPortalProjectScope;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/** Daftar Project Portal Client: cari, filter status dan tipe, satu aksi Lihat. */
class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['status', 'projectType']))
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('code')->label('Nomor Project')->searchable()->sortable(),
                TextColumn::make('project_name')->label('Nama Project')->searchable()->wrap(),
                TextColumn::make('projectType.category')->label('Tipe')
                    ->formatStateUsing(fn (?ProjectCategory $state): string => $state?->label() ?? '—'),
                TextColumn::make('status.code')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                    ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
                TextColumn::make('progress_exact')->label('Progres')->sortable()
                    ->formatStateUsing(fn (TransProjectHd $record): string => Number::format($record->displayProgress(), maxPrecision: 2, locale: 'id').'%'),
                TextColumn::make('start_date')->label('Tanggal Mulai')->date('d M Y')->sortable(),
                TextColumn::make('end_date')->label('Tanggal Selesai')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(collect(ProjectStatus::cases())->mapWithKeys(fn (ProjectStatus $status): array => [$status->value => $status->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null,
                        fn (Builder $query, string $code): Builder => $query->whereRelation('status', 'code', $code))),
                SelectFilter::make('category')->label('Tipe')
                    ->options(collect(ClientPortalProjectScope::CATEGORIES)->mapWithKeys(fn (ProjectCategory $category): array => [$category->value => $category->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null,
                        fn (Builder $query, string $category): Builder => $query->whereRelation('projectType', 'category', $category))),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
