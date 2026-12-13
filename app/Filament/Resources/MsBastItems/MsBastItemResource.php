<?php

namespace App\Filament\Resources\MsBastItems;

use App\Filament\Resources\MsBastItems\Pages\CreateMsBastItem;
use App\Filament\Resources\MsBastItems\Pages\EditMsBastItem;
use App\Filament\Resources\MsBastItems\Pages\ListMsBastItems;
use App\Filament\Resources\MsBastItems\Pages\ViewMsBastItem;
use App\Filament\Resources\MsBastItems\Schemas\MsBastItemForm;
use App\Filament\Resources\MsBastItems\Schemas\MsBastItemInfolist;
use App\Filament\Resources\MsBastItems\Tables\MsBastItemsTable;
use App\Models\MsBastItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Master butir pemeriksaan BAST (SRS v2.0 §3.9.1). */
class MsBastItemResource extends Resource
{
    protected static ?string $model = MsBastItem::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 12;

    protected static ?string $navigationLabel = 'Butir BAST';

    protected static ?string $modelLabel = 'Butir BAST';

    protected static ?string $pluralModelLabel = 'Butir BAST';

    protected static ?string $slug = 'bast-items';

    public static function form(Schema $schema): Schema
    {
        return MsBastItemForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsBastItemInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsBastItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMsBastItems::route('/'),
            'create' => CreateMsBastItem::route('/create'),
            'view' => ViewMsBastItem::route('/{record}'),
            'edit' => EditMsBastItem::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
