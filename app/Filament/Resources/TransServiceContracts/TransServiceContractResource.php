<?php

namespace App\Filament\Resources\TransServiceContracts;

use App\Filament\Resources\TransServiceContracts\Pages\CreateTransServiceContract;
use App\Filament\Resources\TransServiceContracts\Pages\EditTransServiceContract;
use App\Filament\Resources\TransServiceContracts\Pages\ListTransServiceContracts;
use App\Filament\Resources\TransServiceContracts\Pages\ViewMaintenanceReport;
use App\Filament\Resources\TransServiceContracts\Pages\ViewTransServiceContract;
use App\Filament\Resources\TransServiceContracts\RelationManagers\OperatorsRelationManager;
use App\Filament\Resources\TransServiceContracts\RelationManagers\PeriodsRelationManager;
use App\Filament\Resources\TransServiceContracts\Schemas\TransServiceContractForm;
use App\Filament\Resources\TransServiceContracts\Schemas\TransServiceContractInfolist;
use App\Filament\Resources\TransServiceContracts\Tables\TransServiceContractsTable;
use App\Models\TransServiceContract;
use App\Services\Project\ProjectCompanyScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Kontrak layanan Support Service (docs/task/support-service).
 */
class TransServiceContractResource extends Resource
{
    protected static ?string $model = TransServiceContract::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Kontrak Layanan';

    protected static ?string $modelLabel = 'Kontrak Layanan';

    protected static ?string $pluralModelLabel = 'Kontrak Layanan';

    protected static ?string $slug = 'service-contracts';

    public static function form(Schema $schema): Schema
    {
        return TransServiceContractForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransServiceContractInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransServiceContractsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PeriodsRelationManager::class,
            OperatorsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransServiceContracts::route('/'),
            'create' => CreateTransServiceContract::route('/create'),
            'view' => ViewTransServiceContract::route('/{record}'),
            'edit' => EditTransServiceContract::route('/{record}/edit'),
            'maintenance-report' => ViewMaintenanceReport::route('/{record}/laporan/{period}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return ProjectCompanyScope::apply(parent::getEloquentQuery(), 'project')
            ->with(['project.client', 'status'])
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
