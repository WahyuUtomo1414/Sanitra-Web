<?php

namespace App\Filament\Resources\TransSalesInvoiceHds\Schemas;

use App\Filament\Forms\Components\DatePickerWithPresets;
use App\Filament\Forms\Components\TransactionDatePicker;
use App\Models\MsBankAccount;
use App\Models\TransSalesInvoiceHd;
use App\Services\Shared\TransactionDateRule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TransSalesInvoiceHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Invoice')->columnSpanFull()->columns(2)->schema([
                TextInput::make('code')->label('Nomor Invoice')->disabled()->dehydrated(false),
                TextInput::make('grand_total')->label('Total Tagihan')->disabled()->dehydrated(false),
                TransactionDatePicker::make('transaction_date')->label('Tanggal Invoice')->required()
                    ->notBeforeSource(fn (?TransSalesInvoiceHd $record): ?array => $record?->order
                        ? TransactionDateRule::invoiceSource($record->order)
                        : null, 'Invoice'),
                DatePickerWithPresets::make('due_date')->label('Jatuh Tempo')->required()->afterOrEqual('transaction_date')
                    ->presetRelativeTo('transaction_date', 'Tanggal Invoice'),
                Select::make('bank_account_id')->label('Rekening Tujuan')
                    ->relationship('bankAccount', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->where('active', true))
                    ->getOptionLabelFromRecordUsing(fn (MsBankAccount $account): string => $account->optionLabel())
                    ->searchable()->preload()->required(),
                Textarea::make('notes')->label('Catatan')->nullable()->columnSpanFull(),
            ]),
        ]);
    }
}
