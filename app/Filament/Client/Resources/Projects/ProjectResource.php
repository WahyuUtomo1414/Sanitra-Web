<?php

namespace App\Filament\Client\Resources\Projects;

use App\Filament\Client\Resources\Projects\Pages\ListProjects;
use App\Filament\Client\Resources\Projects\Pages\ViewProject;
use App\Filament\Client\Resources\Projects\Schemas\ProjectInfolist;
use App\Filament\Client\Resources\Projects\Tables\ProjectsTable;
use App\Models\TransProjectHd;
use App\Services\Client\ClientPortalProjectScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Project milik klien di Portal Client, baca saja (docs/task/portal-client/05 dan 06). Semua query, termasuk
 * route binding halaman Lihat, lewat ClientPortalProjectScope sehingga ID project lain menghasilkan 404.
 */
class ProjectResource extends Resource
{
    protected static ?string $model = TransProjectHd::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Project';

    protected static ?string $modelLabel = 'Project';

    protected static ?string $pluralModelLabel = 'Project';

    protected static ?string $slug = 'projects';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return ProjectInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return ClientPortalProjectScope::apply(parent::getEloquentQuery(), auth()->user());
    }

    /**
     * Policy TransProjectHd milik panel internal tidak berlaku di portal (role Client tidak punya permission apa pun);
     * akses portal = akun portal dan project lolos ClientPortalProjectScope.
     */
    public static function getViewAnyAuthorizationResponse(): Response
    {
        return auth()->user()?->isPortalUser() ? Response::allow() : Response::deny();
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return auth()->user()?->isPortalUser()
            && ClientPortalProjectScope::projects(auth()->user())->whereKey($record->getKey())->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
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

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'view' => ViewProject::route('/{record}'),
        ];
    }
}
