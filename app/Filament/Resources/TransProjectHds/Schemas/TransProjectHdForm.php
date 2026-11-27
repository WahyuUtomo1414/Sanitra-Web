<?php

namespace App\Filament\Resources\TransProjectHds\Schemas;

use App\Enums\Status\OrderStatus;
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

class TransProjectHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sales Order')->columnSpanFull()->columns(2)->visibleOn('create')->schema([
                Select::make('order_hd_id')->label('Sales Order')->required()->searchable()->live()
                    ->columnSpanFull()
                    ->default(fn (): ?int => request()->integer('order') ?: null)
                    ->getSearchResultsUsing(fn (string $search): array => self::orders()
                        ->where(fn (Builder $query) => $query->where('code', 'like', '%'.$search.'%')
                            ->orWhereHas('client', fn (Builder $client) => $client->where('name', 'like', '%'.$search.'%')))
                        ->limit(50)->get()->mapWithKeys(fn (TransSalesOrderHd $order): array => [$order->id => self::orderLabel($order)])->all())
                    ->getOptionLabelUsing(fn ($value): ?string => ($order = self::orders()->find($value)) ? self::orderLabel($order) : null)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('pic_employee_id', null);
                        self::fillOrderDetails($get, $set);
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
                TextInput::make('project_name')->label('Nama Project')->required()->maxLength(128),
                Select::make('pic_employee_id')->label('PIC')->required()->searchable()
                    ->options(function (Get $get, ?TransProjectHd $record): array {
                        $companyId = $record?->company_id ?? TransSalesOrderHd::query()->whereKey($get('order_hd_id'))->value('company_id');

                        return MsEmployee::query()->where('company_id', $companyId)->where('active', true)
                            ->orderBy('name')->pluck('name', 'id')->all();
                    }),
                DatePicker::make('start_date')->label('Tanggal Mulai')->native(false)->required()->default(fn (): string => today()->toDateString()),
                DatePicker::make('end_date')->label('Tanggal Selesai')->native(false)->required()->afterOrEqual('start_date'),
                Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ]),
        ]);
    }

    private static function orders(): Builder
    {
        return TransSalesOrderHd::query()->with(['client', 'company', 'projectType'])
            ->whereDoesntHave('project')->whereHas('status', fn (Builder $query) => $query
            ->where('type', OrderStatus::type()->value)->where('code', OrderStatus::Open->value));
    }

    private static function orderLabel(TransSalesOrderHd $order): string
    {
        return $order->code.' · '.$order->client?->name;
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
