<?php

namespace App\Filament\Resources\TransProjectHds\Tables;

use App\Enums\Status\ProjectStatus;
use App\Models\MsProjectType;
use App\Models\TransProjectHd;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class TransProjectHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('code')->label('Nomor Project')->searchable()->sortable(),
            TextColumn::make('project_name')->label('Nama Project')->searchable()->wrap(),
            // Status dan Progress di depan: di layar laptop kolom paling kanan terpotong.
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => ProjectStatus::from($state)->label())
                ->color(fn (string $state): string => ProjectStatus::from($state)->color()),
            TextColumn::make('progress_exact')->label('Progress')
                ->formatStateUsing(fn (TransProjectHd $record): string => Number::format($record->displayProgress(), maxPrecision: 2, locale: 'id').'%')->sortable(),
            TextColumn::make('client.name')->label('Klien')->searchable()->wrap(),
            TextColumn::make('projectType.display_name')->label('Tipe Project')->wrap(),
            TextColumn::make('picEmployee.name')->label('PIC')->wrap(),
            TextColumn::make('start_date')->label('Tanggal Mulai')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('end_date')->label('Tanggal Selesai')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('status_id')->label('Status')->relationship('status', 'name',
                modifyQueryUsing: fn (Builder $query) => $query->where('type', ProjectStatus::type()->value)),
            SelectFilter::make('project_type_id')->label('Tipe Project')->relationship('projectType', 'name')
                ->getOptionLabelFromRecordUsing(fn (MsProjectType $record): string => $record->display_name),
            Filter::make('start_date')->label('Rentang Tanggal Mulai')->schema([
                DatePicker::make('from')->label('Dari'),
                DatePicker::make('until')->label('Sampai'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('start_date', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('start_date', '<=', $date))),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
