<?php

namespace App\Filament\Resources\TransServiceDailyHds;

use App\Enums\RoleName;
use App\Filament\Resources\TransServiceDailyHds\Pages\ListTransServiceDailyHds;
use App\Filament\Resources\TransServiceDailyHds\Pages\ViewTransServiceDailyHd;
use App\Filament\Resources\TransServiceDailyHds\Schemas\TransServiceDailyHdInfolist;
use App\Filament\Resources\TransServiceDailyHds\Tables\TransServiceDailyHdsTable;
use App\Models\TransServiceDailyHd;
use App\Services\Project\ProjectCompanyScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Lembar Kerja Harian untuk pemeriksaan (desktop). Pengisian oleh operator lewat halaman Isi LKH (mobile).
 */
class TransServiceDailyHdResource extends Resource
{
    protected static ?string $model = TransServiceDailyHd::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Lembar Kerja Harian';

    protected static ?string $modelLabel = 'Lembar Kerja Harian';

    protected static ?string $pluralModelLabel = 'Lembar Kerja Harian';

    protected static ?string $slug = 'service-daily-reports';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransServiceDailyHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransServiceDailyHdsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransServiceDailyHds::route('/'),
            'view' => ViewTransServiceDailyHd::route('/{record}'),
        ];
    }

    /** Operator hanya melihat LKH miliknya. */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = ProjectCompanyScope::apply(parent::getEloquentQuery(), 'contract.project')->with(['contract.project.client', 'operator', 'status', 'period.status', 'verifiedBy', 'rejectedBy']);

        if ($user !== null && $user->hasRole(RoleName::Operator->value)
            && ! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Supervisor->value, RoleName::Teknis->value])) {
            $query->where('operator_employee_id', $user->employee_id ?? 0);
        }

        return $query;
    }
}
