<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hanya punya created_at. Waktunya diisi Laravel (zona waktu aplikasi), bukan default CURRENT_TIMESTAMP
 * database yang di server memakai UTC.
 */
class ImportLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'sys_import_log';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'errors' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
