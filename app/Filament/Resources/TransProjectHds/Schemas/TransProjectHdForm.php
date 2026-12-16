<?php

namespace App\Filament\Resources\TransProjectHds\Schemas;

use App\Enums\RoleName;
use App\Enums\Status\OrderStatus;
use App\Filament\Forms\Components\DatePickerWithPresets;
use App\Models\MsEmployee;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class TransProjectHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sales Order')->columnSpanFull()->columns(2)->visibleOn('create')->schema([
                Select::make('order_hd_id')->label('Sales Order')->required()->searchable()->live()
                    ->columnSpanFull()
                    ->default(fn (): ?int => request()->integer('order') ?: null)
                    ->options(fn (): array => self::orders()->latest('id')->get()
                        ->mapWithKeys(fn (TransSalesOrderHd $order): array => [$order->id => self::orderLabel($order)])->all())
                    ->helperText('Hanya Sales Order Berjalan yang belum memiliki project.')
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('pic_employee_id', null);
                        self::fillOrderDetails($get, $set);
                        if (blank($get('project_name'))) {
                            $set('project_name', self::suggestedProjectName($get('order_hd_id')));
                        }
                    })
                    ->afterStateHydrated(fn (Get $get, Set $set) => self::fillOrderDetails($get, $set)),
                TextInput::make('order_client')->label('Klien')->disabled()->dehydrated(false),
                TextInput::make('order_company')->label('Perusahaan')->disabled()->dehydrated(false),
                TextInput::make('order_type')->label('Tipe Project')->disabled()->dehydrated(false)
                    ->helperText(fn (Get $get): ?string => TransSalesOrderHd::query()->find($get('order_hd_id'))?->projectType?->isConstruction()
                        ? 'Tahap pelaksanaan dibuat setelah planning difinalisasi.'
                        : null),
            ]),
            Section::make('Informasi Project')->columnSpanFull()->columns(2)->schema([
                TextInput::make('project_name')->label('Nama Project')->required()->maxLength(128)
                    ->helperText(fn (string $operation): ?string => $operation === 'create' ? 'Terisi otomatis dari tipe project dan klien; boleh diubah.' : null),
                Select::make('pic_employee_id')->label('PIC')->required()->searchable()
                    ->options(fn (Get $get, ?TransProjectHd $record): array => self::picOptions(
                        $record?->company_id ?? TransSalesOrderHd::query()->whereKey($get('order_hd_id'))->value('company_id'),
                    )),
                DatePicker::make('start_date')->label('Tanggal Mulai')->native(false)->required()
                    ->default(fn (): string => today()->toDateString()),
                DatePickerWithPresets::make('end_date')->label('Tanggal Selesai')->required()->afterOrEqual('start_date')
                    ->presetDays([])->presetMonths([1, 2, 3, 6])->presetRelativeTo('start_date', 'Tanggal Mulai'),
                Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * Karyawan aktif perusahaan penerbit. Teknis dan PPIC (yang biasa jadi PIC) ditaruh di grup pertama; role lain
     * tetap bisa dipilih karena aturan PIC hanya "karyawan aktif perusahaan penerbit".
     *
     * @return array<string, array<int, string>>
     */
    private static function picOptions(int|string|null $companyId): array
    {
        if (blank($companyId)) {
            return [];
        }

        $usualRoles = [RoleName::Teknis->value, RoleName::Ppic->value];
        [$usual, $others] = MsEmployee::query()->where('company_id', $companyId)->where('active', true)
            ->with('user.roles:id,name')->orderBy('name')->get()
            ->partition(fn (MsEmployee $employee): bool => (bool) $employee->user?->roles->pluck('name')->intersect($usualRoles)->isNotEmpty());

        return array_filter([
            'Teknis dan PPIC' => $usual->pluck('name', 'id')->all(),
            'Karyawan lain' => $others->pluck('name', 'id')->all(),
        ]);
    }

    /** Usulan nama project: tipe project dan klien dari Sales Order, misalnya "Konstruksi IPAL · PT Contoh". */
    private static function suggestedProjectName(int|string|null $orderId): ?string
    {
        $order = filled($orderId) ? self::orders()->find($orderId) : null;
        if ($order === null) {
            return null;
        }

        return Str::limit(collect([$order->projectType?->display_name, $order->client?->name])->filter()->implode(' · '), 128, '');
    }

    private static function orders(): Builder
    {
        return TransSalesOrderHd::query()->with(['client', 'company', 'projectType'])
            ->whereDoesntHave('project')->whereHas('status', fn (Builder $query) => $query
            ->where('type', OrderStatus::type()->value)->where('code', OrderStatus::Open->value));
    }

    private static function orderLabel(TransSalesOrderHd $order): string
    {
        return $order->code.' - '.$order->client?->name;
    }

    private static function fillOrderDetails(Get $get, Set $set): void
    {
        foreach (self::orderDetails($get('order_hd_id')) as $field => $value) {
            $set($field, $value);
        }
    }

    /**
     * Klien, perusahaan, dan tipe dari Sales Order terpilih (tampilan saja, tidak disimpan).
     *
     * @return array{order_client: ?string, order_company: ?string, order_type: ?string}
     */
    public static function orderDetails(int|string|null $orderId): array
    {
        $order = filled($orderId) ? self::orders()->find($orderId) : null;

        return [
            'order_client' => $order?->client?->name,
            'order_company' => $order?->company?->legal_name,
            'order_type' => $order?->projectType?->display_name,
        ];
    }
}
