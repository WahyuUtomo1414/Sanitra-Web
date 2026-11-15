<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\MsBastTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsBastTemplate extends Model
{
    /** @use HasFactory<MsBastTemplateFactory> */
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_bast_template';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function projectType(): BelongsTo
    {
        return $this->belongsTo(MsProjectType::class, 'project_type_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MsBastTemplateDt::class, 'template_id')->orderBy('sequence');
    }
}
