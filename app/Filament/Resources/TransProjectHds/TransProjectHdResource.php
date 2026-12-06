<?php

namespace App\Filament\Resources\TransProjectHds;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\Pages\CreateTransProjectHd;
use App\Filament\Resources\TransProjectHds\Pages\EditTransProjectHd;
use App\Filament\Resources\TransProjectHds\Pages\ListTransProjectHds;
use App\Filament\Resources\TransProjectHds\Pages\ManageProjectPlanning;
use App\Filament\Resources\TransProjectHds\Pages\ProjectSCurve;
use App\Filament\Resources\TransProjectHds\Pages\ViewTransProjectHd;
use App\Filament\Resources\TransProjectHds\RelationManagers\BastsRelationManager;
use App\Filament\Resources\TransProjectHds\RelationManagers\ConstructionStagesRelationManager;
use App\Filament\Resources\TransProjectHds\RelationManagers\IssuesRelationManager;
use App\Filament\Resources\TransProjectHds\RelationManagers\MonitoringRelationManager;
use App\Filament\Resources\TransProjectHds\RelationManagers\StagesRelationManager;
use App\Filament\Resources\TransProjectHds\Schemas\TransProjectHdForm;
use App\Filament\Resources\TransProjectHds\Schemas\TransProjectHdInfolist;
use App\Filament\Resources\TransProjectHds\Tables\TransProjectHdsTable;
use App\Models\TransProjectHd;
use App\Services\Project\ProjectCompanyScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TransProjectHdResource extends Resource
{
    protected static ?string $model = TransProjectHd::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Project';

    protected static ?string $modelLabel = 'Project';

    protected static ?string $pluralModelLabel = 'Project';

    protected static ?string $slug = 'projects';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return TransProjectHdForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransProjectHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransProjectHdsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StagesRelationManager::class,
            ConstructionStagesRelationManager::class,
            IssuesRelationManager::class,
            MonitoringRelationManager::class,
            BastsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransProjectHds::route('/'),
            'create' => CreateTransProjectHd::route('/create'),
            'view' => ViewTransProjectHd::route('/{record}'),
            'edit' => EditTransProjectHd::route('/{record}/edit'),
            'planning' => ManageProjectPlanning::route('/{record}/planning'),
            'kurva-s' => ProjectSCurve::route('/{record}/kurva-s'),
        ];
    }

    /** Teknis hanya melihat project perusahaannya, lihat ProjectCompanyScope. */
    public static function getEloquentQuery(): Builder
    {
        return ProjectCompanyScope::apply(parent::getEloquentQuery());
    }

    public static function canEdit(Model $record): bool
    {
        return ! in_array($record->status?->code, [ProjectStatus::Completed->value, ProjectStatus::Cancelled->value], true)
            && parent::canEdit($record);
    }
}
