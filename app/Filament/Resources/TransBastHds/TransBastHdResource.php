<?php

namespace App\Filament\Resources\TransBastHds;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBastHds\Pages\CreateTransBastHd;
use App\Filament\Resources\TransBastHds\Pages\EditTransBastHd;
use App\Filament\Resources\TransBastHds\Pages\ListTransBastHds;
use App\Filament\Resources\TransBastHds\Pages\ViewTransBastHd;
use App\Filament\Resources\TransBastHds\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\TransBastHds\Schemas\TransBastHdForm;
use App\Filament\Resources\TransBastHds\Schemas\TransBastHdInfolist;
use App\Filament\Resources\TransBastHds\Tables\TransBastHdsTable;
use App\Models\TransBastHd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TransBastHdResource extends Resource
{
    protected static ?string $model = TransBastHd::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?string $navigationLabel = 'BAST';

    protected static ?string $modelLabel = 'BAST';

    protected static ?string $pluralModelLabel = 'BAST';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $slug = 'basts';

    public static function form(Schema $schema): Schema
    {
        return TransBastHdForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransBastHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransBastHdsTable::configure($table);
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
            'index' => ListTransBastHds::route('/'),
            'create' => CreateTransBastHd::route('/create'),
            'view' => ViewTransBastHd::route('/{record}'),
            'edit' => EditTransBastHd::route('/{record}/edit'),
        ];
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status?->code !== BastStatus::Signed->value && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status?->code === BastStatus::Draft->value && parent::canDelete($record);
    }
}
