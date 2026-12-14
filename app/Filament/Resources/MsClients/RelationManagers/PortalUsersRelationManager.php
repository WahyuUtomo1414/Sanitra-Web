<?php

namespace App\Filament\Resources\MsClients\RelationManagers;

use App\Models\MsClient;
use App\Models\User;
use App\Services\Client\CreateClientPortalUserService;
use App\Services\Client\ResetClientPortalPasswordService;
use App\Services\Client\SetClientPortalUserActiveService;
use App\Traits\NotifiesServiceErrors;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Tab Akun Portal di halaman Klien (docs/task/portal-client/04-akun-portal.md): Marketing, PPIC, Admin, dan Super
 * Admin membuat, me-reset password, dan menonaktifkan akun Portal Client. Aturannya di service App\Services\Client.
 */
class PortalUsersRelationManager extends RelationManager
{
    use NotifiesServiceErrors;

    private const PERMISSION = 'ManagePortalUser:MsClient';

    protected static string $relationship = 'portalUsers';

    protected static ?string $title = 'Akun Portal';

    protected static ?string $modelLabel = 'akun portal';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows(self::PERMISSION);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->description('Akun untuk klien memantau progres project di /portal. Password diserahkan langsung ke klien; aplikasi tidak mengirim email.')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                IconColumn::make('active')->label('Aktif')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                Action::make('createPortalUser')->label('Buat Akun')->icon('heroicon-o-user-plus')
                    ->authorize(self::PERMISSION)
                    ->modalHeading('Buat Akun Portal')
                    ->modalDescription(fn (): ?string => CreateClientPortalUserService::isEligible($this->client()) ? null
                        : 'Klien ini belum punya SO berstatus Berjalan atau project Konsultan/Konstruksi yang sedang berjalan, sehingga akun portal belum bisa dibuat.')
                    ->schema([
                        TextInput::make('name')->label('Nama')->required()->maxLength(255),
                        TextInput::make('email')->label('Email')->email()->rule('email:filter')->required()->maxLength(255)
                            ->unique(table: 'users', column: 'email'),
                        $this->passwordInput('password', 'Password Awal'),
                    ])
                    ->action(function (array $data, Action $action): void {
                        Gate::authorize(self::PERMISSION);
                        $this->runServiceAction($action, fn (): User => app(CreateClientPortalUserService::class)
                            ->execute($this->client(), $data['name'], $data['email'], $data['password']));
                        Notification::make()->success()->title('Akun portal dibuat')
                            ->body('Serahkan email dan password langsung ke klien. Klien masuk di '.url('/portal').' dan bisa mengganti password sendiri.')
                            ->persistent()->send();
                    }),
            ])
            ->recordActions([
                Action::make('resetPassword')->label('Reset Password')->icon('heroicon-o-key')->color('gray')
                    ->authorize(self::PERMISSION)
                    ->schema([$this->passwordInput('password', 'Password Baru')])
                    ->action(function (User $record, array $data, Action $action): void {
                        Gate::authorize(self::PERMISSION);
                        $this->runServiceAction($action, fn (): User => app(ResetClientPortalPasswordService::class)
                            ->execute($this->client(), $record, $data['password']));
                        Notification::make()->success()->title('Password direset')->body('Serahkan password baru langsung ke klien.')->send();
                    }),
                Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (User $record): string => $record->active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                    ->color(fn (User $record): string => $record->active ? 'danger' : 'success')
                    ->authorize(self::PERMISSION)
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record): string => $record->active
                        ? 'Akun langsung tidak bisa membuka portal, termasuk sesi yang masih terbuka.'
                        : 'Akun bisa masuk portal lagi dengan password terakhirnya.')
                    ->action(function (User $record, Action $action): void {
                        Gate::authorize(self::PERMISSION);
                        $this->runServiceAction($action, fn (): User => app(SetClientPortalUserActiveService::class)
                            ->execute($this->client(), $record, ! $record->active));
                    }),
            ]);
    }

    private function passwordInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->password()->revealable()->required()->minLength(8)->maxLength(255)
            ->helperText('Minimal 8 karakter.')
            ->suffixAction(Action::make('generate'.Str::studly($name))->icon('heroicon-o-sparkles')->tooltip('Buat password acak')
                ->action(fn (Set $set) => $set($name, Str::password(12, symbols: false))));
    }

    private function client(): MsClient
    {
        /** @var MsClient */
        return $this->getOwnerRecord();
    }
}
