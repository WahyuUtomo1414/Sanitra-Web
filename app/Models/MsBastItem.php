<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\MsBastItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsBastItem extends Model
{
    /** @use HasFactory<MsBastItemFactory> */
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_bast_item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'allow_photo' => 'boolean'];
    }
}
