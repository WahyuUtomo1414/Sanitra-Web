<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\Status\BastStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransBasts\TransBastResource;
use App\Models\TransBast;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Daftar BAST milik project. Tombol "Buat BAST" membuka form menu BAST dengan project ini sudah terpilih. */
class BastsRelationManager extends RelationManager
{
    protected static string $relationship = 'basts';

    protected static ?string $modelLabel = 'BAST';

    protected static ?string $title = 'BAST';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        // Support Service tidak memakai BAST, jadi tab BAST disembunyikan.
        return TransBastResource::canViewAny() && ! $ownerRecord->isSupportService() && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('transaction_date', 'desc')->columns([
            TextColumn::make('code')->label('Nomor BAST'),
            TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y'),
            TextColumn::make('work_name')->label('Nama Pekerjaan')->limit(60),
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => BastStatus::from($state)->label())
                ->color(fn (string $state): string => BastStatus::from($state)->color()),
        ])->headerActions([
            Action::make('createBast')->label('Buat BAST')->icon('heroicon-o-plus')
                ->authorize(fn (): bool => TransBastResource::canCreate())
                ->visible(fn (): bool => $this->getOwnerRecord()->status?->code !== ProjectStatus::Cancelled->value)
                ->url(fn (): string => TransBastResource::getUrl('create', ['project' => $this->getOwnerRecord()->getKey()])),
        ])->emptyStateDescription(fn (): ?string => TransBastResource::canCreate()
            ? 'Belum ada BAST. Klik "Buat BAST" untuk membuat berita acara serah terima project ini.'
            : null)->recordActions([
                Action::make('viewBast')->label('Lihat')
                    ->authorize(fn (TransBast $record): bool => TransBastResource::canView($record))
                    ->url(fn (TransBast $record): string => TransBastResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
