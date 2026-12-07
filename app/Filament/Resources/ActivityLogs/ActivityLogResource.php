<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\RoleName;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\ViewActivityLog;
use App\Filament\Resources\ActivityLogs\Schemas\ActivityLogInfolist;
use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLogResource extends Resource
{
    /** @var array<string, string> */
    private const ENTITY_LABELS = [
        'MsBankAccount' => 'Rekening Bank',
        'MsClient' => 'Klien',
        'MsClientContact' => 'Kontak Klien',
        'MsCompany' => 'Perusahaan',
        'MsDocument' => 'Dokumen',
        'MsEmployee' => 'Karyawan',
        'MsItem' => 'Item',
        'MsItemCategory' => 'Kategori Item',
        'MsItemUnit' => 'Satuan Item',
        'MsProjectType' => 'Tipe Project',
        'MsProjectWorkflow' => 'Alur Project',
        'MsServiceChecklistHd' => 'Daftar Pekerjaan IPAL',
        'MsStatus' => 'Status',
        'MsTermHd' => 'Master Termin',
        'MsUnit' => 'Satuan',
        'TransBast' => 'BAST',
        'TransProjectDt' => 'Tahap Project',
        'TransProjectHd' => 'Project',
        'TransProjectIssue' => 'Kendala Project',
        'TransProjectPlanningHd' => 'Planning Project',
        'TransSalesInvoiceHd' => 'Invoice',
        'TransSalesOrderHd' => 'Sales Order',
        'TransSalesPayment' => 'Pembayaran',
        'TransSalesQuotationHd' => 'Penawaran',
        'TransSalesTerm' => 'Termin',
        'TransServiceContract' => 'Kontrak Layanan',
        'TransServiceContractOperator' => 'Operator Kontrak',
        'TransServiceDailyHd' => 'LKH',
        'TransServicePeriod' => 'Periode Layanan',
    ];

    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Activity Log';

    protected static ?string $modelLabel = 'Activity Log';

    protected static ?string $pluralModelLabel = 'Activity Log';

    protected static ?string $slug = 'activity-logs';

    /** Nama entitas yang mudah dibaca untuk kolom "Tipe Entitas" (alias morph atau nama class). */
    public static function entityLabel(?string $subjectType): string
    {
        if (blank($subjectType)) {
            return '-';
        }

        $class = class_basename(Relation::getMorphedModel($subjectType) ?? $subjectType);

        return self::ENTITY_LABELS[$class] ?? $class;
    }

    /** Super Admin melihat semua log; role lain hanya log yang dilakukan akunnya sendiri. */
    public static function canSeeAllActivities(): bool
    {
        return (bool) auth()->user()?->hasRole(RoleName::SuperAdmin->value);
    }

    /** @param  Builder<Activity>  $query */
    public static function scopeToVisibleActivities(Builder $query): Builder
    {
        if (static::canSeeAllActivities()) {
            return $query;
        }

        return $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', auth()->id());
    }

    public static function getEloquentQuery(): Builder
    {
        return static::scopeToVisibleActivities(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table);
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
            'index' => ListActivityLogs::route('/'),
            'view' => ViewActivityLog::route('/{record}'),
        ];
    }
}
