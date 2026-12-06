<?php

namespace App\Filament\Resources\TransServiceContracts\RelationManagers;

use App\Enums\EmployeePosition;
use App\Filament\Resources\TransServiceContracts\Schemas\TransServiceContractForm;
use App\Models\TransServiceContractOperator;
use App\Services\ServiceContract\ManageContractOperatorsService;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class OperatorsRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    protected static string $relationship = 'operators';

    protected static ?string $modelLabel = 'operator';

    protected static ?string $title = 'Operator Lapangan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date')
            ->columns([
                TextColumn::make('employee.name')->label('Operator'),
                IconColumn::make('is_primary')->label('Utama')->boolean(),
                TextColumn::make('start_date')->label('Mulai Tugas')->date('d M Y'),
                TextColumn::make('end_date')->label('Akhir Tugas')->date('d M Y')->placeholder('Masih bertugas'),
                TextColumn::make('employee.user.email')->label('Akun Login')->placeholder('Belum punya akun')
                    ->tooltip('Operator perlu akun login untuk mengisi Lembar Kerja Harian.'),
            ])
            ->headerActions([
                Action::make('addOperator')->label('Tambah Operator')
                    ->visible(fn (): bool => $this->canManage())
                    ->schema([
                        Select::make('employee_id')->label('Operator')
                            ->options(fn (): array => TransServiceContractForm::employeeOptions(EmployeePosition::Operator,
                                TransServiceContractForm::projectCompanyId($this->getOwnerRecord(), null)))->searchable()->required(),
                        DatePicker::make('start_date')->label('Mulai Tugas')->default(today())->required(),
                        Toggle::make('is_primary')->label('Jadikan Operator Utama'),
                        Textarea::make('notes')->label('Catatan'),
                    ])
                    ->action(function (array $data, Action $action): void {
                        abort_unless($this->canManage(), 403);
                        $this->runServiceAction($action, fn () => app(ManageContractOperatorsService::class)->add($this->getOwnerRecord(), $data));
                    }),
            ])
            ->recordActions([
                Action::make('makePrimary')->label('Jadikan Utama')->icon('heroicon-o-star')
                    ->visible(fn (TransServiceContractOperator $record): bool => $this->canManage() && ! $record->is_primary && $record->end_date === null)
                    ->requiresConfirmation()
                    ->action(function (TransServiceContractOperator $record, Action $action): void {
                        abort_unless($this->canManage(), 403);
                        $this->runServiceAction($action, fn () => app(ManageContractOperatorsService::class)->makePrimary($record));
                    }),
                Action::make('endAssignment')->label('Akhiri Tugas')->icon('heroicon-o-user-minus')->color('danger')
                    ->visible(fn (TransServiceContractOperator $record): bool => $this->canManage() && $record->end_date === null)
                    ->schema([DatePicker::make('end_date')->label('Akhir Tugas')->default(today())->required()])
                    ->action(function (TransServiceContractOperator $record, array $data, Action $action): void {
                        abort_unless($this->canManage(), 403);
                        $this->runServiceAction($action, fn () => app(ManageContractOperatorsService::class)->end($record, $data['end_date']));
                    }),
            ]);
    }

    private function canManage(): bool
    {
        return Gate::allows('update', $this->getOwnerRecord());
    }
}
