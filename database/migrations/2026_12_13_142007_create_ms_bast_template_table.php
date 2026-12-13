<?php

use App\Traits\MasterTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master butir pemeriksaan BAST dan template BAST (SRS v2.0 §3.9.1–3.9.2).
 * Rancangan: docs/task/bast/README.md.
 */
return new class extends Migration
{
    use MasterTableColumns;

    public function up(): void
    {
        Schema::create('ms_bast_item', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('question', 255);
            $table->text('description')->nullable();
            $table->boolean('allow_photo')->default(false);
            $this->addAuditColumns($table);
        });

        Schema::create('ms_bast_template', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 128);
            $table->foreignId('project_type_id')->nullable()->constrained('ms_project_type');
            $table->string('document_title', 255);
            $table->text('description')->nullable();
            $this->addAuditColumns($table);
        });

        Schema::create('ms_bast_template_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('ms_bast_template')->cascadeOnDelete();
            $table->foreignId('bast_item_id')->constrained('ms_bast_item');
            $table->unsignedSmallInteger('sequence');
            $table->boolean('is_required')->default(true);
            $this->addAuditColumns($table);

            $table->index(['template_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_bast_template_dt');
        Schema::dropIfExists('ms_bast_template');
        Schema::dropIfExists('ms_bast_item');
    }
};
