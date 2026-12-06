<?php

namespace App\Filament\Resources\MsServiceChecklistHds;

use App\Filament\Resources\MsServiceChecklistHds\Pages\CreateMsServiceChecklistHd;
use App\Filament\Resources\MsServiceChecklistHds\Pages\EditMsServiceChecklistHd;
use App\Filament\Resources\MsServiceChecklistHds\Pages\ListMsServiceChecklistHds;
use App\Filament\Resources\MsServiceChecklistHds\Pages\PreviewServiceChecklistSheet;
use App\Filament\Resources\MsServiceChecklistHds\Pages\ViewMsServiceChecklistHd;
use App\Filament\Resources\MsServiceChecklistHds\Schemas\MsServiceChecklistHdForm;
use App\Filament\Resources\MsServiceChecklistHds\Schemas\MsServiceChecklistHdInfolist;
use App\Filament\Resources\MsServiceChecklistHds\Tables\MsServiceChecklistHdsTable;
use App\Models\MsServiceChecklistHd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Master daftar pekerjaan IPAL untuk Lembar Kerja Harian Support Service.
 */
class MsServiceChecklistHdResource extends Resource
{
    protected static ?string $model = MsServiceChecklistHd::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationLabel = 'Daftar Pekerjaan IPAL';

    protected static ?string $modelLabel = 'Daftar Pekerjaan IPAL';

    protected static ?string $pluralModelLabel = 'Daftar Pekerjaan IPAL';

    protected static ?string $slug = 'service-checklists';

    public static function form(Schema $schema): Schema
    {
        return MsServiceChecklistHdForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsServiceChecklistHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsServiceChecklistHdsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMsServiceChecklistHds::route('/'),
            'create' => CreateMsServiceChecklistHd::route('/create'),
            'sheet' => PreviewServiceChecklistSheet::route('/tampilan-lkh'),
            'view' => ViewMsServiceChecklistHd::route('/{record}'),
            'edit' => EditMsServiceChecklistHd::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('details')
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
