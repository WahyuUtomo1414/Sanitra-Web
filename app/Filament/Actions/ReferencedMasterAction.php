<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Menonaktifkan aksi hapus (lunak/permanen) master yang sudah dipakai data lain, dengan tooltip alasannya.
 * Pasangan UI untuk trait BlocksDeletingWhenReferenced.
 */
class ReferencedMasterAction
{
    public const BLOCKED_MESSAGE = 'Tidak dapat dihapus karena sudah dipakai data lain. Nonaktifkan saja bila tidak dipakai lagi.';

    public static function guard(Action $action): Action
    {
        return $action
            ->disabled(fn (Model $record): bool => $record->isReferenced())
            ->tooltip(fn (Model $record): ?string => match (true) {
                ! $record->isReferenced() => null,
                method_exists($record, 'deletionBlockedMessage') => $record->deletionBlockedMessage(),
                default => self::BLOCKED_MESSAGE,
            });
    }
}
