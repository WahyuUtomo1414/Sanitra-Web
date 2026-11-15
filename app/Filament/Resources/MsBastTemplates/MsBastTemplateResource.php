<?php

namespace App\Filament\Resources\MsBastTemplates;

use App\Filament\Resources\MsBastTemplates\Pages\CreateMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\Pages\EditMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\Pages\ListMsBastTemplates;
use App\Filament\Resources\MsBastTemplates\Pages\ViewMsBastTemplate;
use App\Filament\Resources\MsBastTemplates\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\MsBastTemplates\Schemas\MsBastTemplateForm;
use App\Filament\Resources\MsBastTemplates\Schemas\MsBastTemplateInfolist;
use App\Filament\Resources\MsBastTemplates\Tables\MsBastTemplatesTable;
use App\Models\MsBastTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MsBastTemplateResource extends Resource
{
    protected static ?string $model = MsBastTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?string $navigationLabel = 'Template BAST';

    protected static ?string $modelLabel = 'Template BAST';

    protected static ?string $pluralModelLabel = 'Template BAST';

    protected static ?string $recordTitleAttribute = 'name';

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
            ItemsRelationManager::class,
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

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
