<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\RoleName;
use App\Models\MsEmployee;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Akun')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->rule('email:filter')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(128),

                    TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->minLength(8)
                        ->maxLength(255),
                ]),

            Section::make('Relasi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('employee_id')
                        ->label('Karyawan')
                        ->options(fn (?User $record) => MsEmployee::query()
                            ->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $record?->employee_id))
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->unique(ignoreRecord: true)
                        ->helperText('Wajib untuk semua akun kecuali Super Admin; akun tanpa karyawan aktif tidak bisa masuk.')
                        ->nullable(),

                    CheckboxList::make('roles')
                        ->label('Role')
                        ->relationship('roles', 'name')
                        ->options(fn () => Role::query()->whereNotIn('name', ['super_admin', RoleName::Client->value])->orderBy('name')->pluck('name', 'id'))
                        ->hidden(fn (?User $record): bool => (bool) $record?->hasRole('super_admin'))
                        ->required()
                        ->validationMessages(['required' => 'Pilih minimal satu role.'])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Media')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    FileUpload::make('avatar')
                        ->label('Avatar')
                        ->image()
                        ->disk('public')
                        ->directory('users/avatar')
                        ->visibility('public')
                        ->maxSize(2048)
                        ->nullable(),
                ]),
        ]);
    }
}
