<?php

namespace App\Filament\Resources\TransBasts;

use App\Enums\Status\BastStatus;
use App\Filament\Resources\TransBasts\Pages\CreateTransBast;
use App\Filament\Resources\TransBasts\Pages\EditTransBast;
use App\Filament\Resources\TransBasts\Pages\ListTransBasts;
use App\Filament\Resources\TransBasts\Pages\ViewTransBast;
use App\Filament\Resources\TransBasts\Schemas\TransBastForm;
use App\Filament\Resources\TransBasts\Schemas\TransBastInfolist;
use App\Filament\Resources\TransBasts\Tables\TransBastsTable;
use App\Models\TransBast;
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

class TransBastResource extends Resource
{
    protected static ?string $model = TransBast::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'BAST';

    protected static ?string $modelLabel = 'BAST';

    protected static ?string $pluralModelLabel = 'BAST';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $slug = 'basts';

    public static function form(Schema $schema): Schema
    {
        return TransBastForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransBastInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransBastsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransBasts::route('/'),
            'create' => CreateTransBast::route('/create'),
            'view' => ViewTransBast::route('/{record}'),
            'edit' => EditTransBast::route('/{record}/edit'),
        ];
    }

    /** BAST selalu merujuk project; Teknis hanya melihat BAST project perusahaannya. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if (ProjectCompanyScope::companyIdFor(auth()->user()) === null) {
            return $query;
        }

        return $query->whereHasMorph('reference', [TransProjectHd::class],
            fn (Builder $project): Builder => ProjectCompanyScope::apply($project));
    }

    /** BAST dapat diubah, diisi, dan dihapus selama belum ditandatangani (Draft atau Lengkap). */
    public static function canEdit(Model $record): bool
    {
        return $record->status?->code !== BastStatus::Signed->value && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status?->code !== BastStatus::Signed->value && parent::canDelete($record);
    }
}
