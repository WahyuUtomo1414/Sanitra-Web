<?php

namespace App\Filament\Resources\MsBastTemplates;

use App\Filament\Resources\MsBastTemplates\Pages\CreateMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\Pages\EditMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\Pages\ListMsBastTemplates;
use App\Filament\Resources\MsBastTemplates\Pages\ViewMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\Schemas\MsBastTemplateForm;
use App\Filament\Resources\MsBastTemplates\Schemas\MsBastTemplateInfolist;
use App\Filament\Resources\MsBastTemplates\Tables\MsBastTemplatesTable;
use App\Models\MsBastTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Master butir pemeriksaan BAST (SRS v2.0 §3.9.2). */
class MsBastTemplateResource extends Resource
{
    protected static ?string $model = MsBastTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 13;

    protected static ?string $navigationLabel = 'Template BAST';

    protected static ?string $modelLabel = 'Template BAST';

    protected static ?string $pluralModelLabel = 'Template BAST';

    protected static ?string $slug = 'bast-templates';

    public static function form(Schema $schema): Schema
    {
        return MsBastTemplateForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsBastTemplateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsBastTemplatesTable::configure($table);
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
            'index' => ListMsBastTemplates::route('/'),
            'create' => CreateMsBastTemplate::route('/create'),
            'view' => ViewMsBastTemplate::route('/{record}'),
            'edit' => EditMsBastTemplate::route('/{record}/edit'),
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
