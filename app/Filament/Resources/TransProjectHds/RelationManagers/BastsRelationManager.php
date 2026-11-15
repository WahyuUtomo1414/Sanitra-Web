<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBastHds\TransBastHdResource;
use App\Models\TransBastHd;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class BastsRelationManager extends RelationManager
{
    protected static string $relationship = 'basts';

    protected static ?string $title = 'BAST';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return TransBastHdResource::canViewAny() && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('transaction_date', 'desc')->columns([
            TextColumn::make('code')->label('Nomor BAST'),
            TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y'),
            TextColumn::make('template.name')->label('Template'),
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                ->color(fn (string $state): string => BastStatus::from($state)->color()),
        ])->recordActions([
            Action::make('viewBast')->label('Lihat')
                ->authorize(fn (TransBastHd $record): bool => TransBastHdResource::canView($record))
                ->url(fn (TransBastHd $record): string => TransBastHdResource::getUrl('view', ['record' => $record])),
        ]);
    }
}
