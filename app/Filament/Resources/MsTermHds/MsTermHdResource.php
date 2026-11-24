<?php

namespace App\Filament\Resources\MsTermHds;

use App\Filament\Resources\MsTermHds\Pages\CreateMsTermHd;
use App\Filament\Resources\MsTermHds\Pages\EditMsTermHd;
use App\Filament\Resources\MsTermHds\Pages\ListMsTermHds;
use App\Filament\Resources\MsTermHds\Pages\ViewMsTermHd;
use App\Filament\Resources\MsTermHds\Schemas\MsTermHdForm;
use App\Filament\Resources\MsTermHds\Schemas\MsTermHdInfolist;
use App\Filament\Resources\MsTermHds\Tables\MsTermHdsTable;
use App\Models\MsTermHd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Template Termin: skema termin siap pakai untuk quotation (docs/task/termin/README.md).
 */
class MsTermHdResource extends Resource
{
    protected static ?string $model = MsTermHd::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Template Termin';

    protected static ?string $modelLabel = 'Template Termin';

    protected static ?string $pluralModelLabel = 'Template Termin';

    protected static ?string $slug = 'term-templates';

    public static function form(Schema $schema): Schema
    {
        return MsTermHdForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsTermHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsTermHdsTable::configure($table);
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
            'index' => ListMsTermHds::route('/'),
            'create' => CreateMsTermHd::route('/create'),
            'view' => ViewMsTermHd::route('/{record}'),
            'edit' => EditMsTermHd::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('details')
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
