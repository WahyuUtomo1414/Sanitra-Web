<?php

use App\Traits\MasterTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master daftar pekerjaan IPAL (grup + pekerjaan) dari template Lembar Kerja Harian.
 * Rancangan: docs/task/support-service/01-tabel.md §2.
 */
return new class extends Migration
{
    use MasterTableColumns;

    public function up(): void
    {
        Schema::create('ms_service_checklist_hd', function (Blueprint $table) {
            $table->id();
            $table->string('section', 1);
            $table->string('group_name', 128);
            $table->unsignedSmallInteger('sequence');
            $table->boolean('is_single_row')->default(false);
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['section', 'sequence']);
        });

        Schema::create('ms_service_checklist_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_hd_id')->constrained('ms_service_checklist_hd')->cascadeOnDelete();
            $table->string('task_name', 255);
            $table->unsignedSmallInteger('sequence');
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['checklist_hd_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_service_checklist_dt');
        Schema::dropIfExists('ms_service_checklist_hd');
    }
};
