<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_project_planning_hd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_hd_id')->constrained('trans_project_hd');
            $table->unsignedSmallInteger('version')->default(1);
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            /** Alasan membuat versi baru (wajib untuk versi > 1). */
            $table->text('revision_reason')->nullable();
            $this->addAuditColumns($table);

            $table->unique(['project_hd_id', 'version']);
        });

        Schema::create('trans_project_planning_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_hd_id')->constrained('trans_project_planning_hd');
            /** Tahap bertingkat 2 level (Konstruksi): terisi = sub-pekerjaan, kosong = tahap. */
            $table->foreignId('parent_id')->nullable()->constrained('trans_project_planning_dt')->cascadeOnDelete();
            /** Baris versi sebelumnya yang disalin, untuk menyesuaikan tahap pelaksanaan saat revisi difinalisasi. */
            $table->foreignId('revised_from_id')->nullable()->constrained('trans_project_planning_dt')->nullOnDelete();
            $table->foreignId('project_workflow_id')->nullable()->constrained('ms_project_workflow');
            $table->unsignedSmallInteger('sequence');
            $table->string('work_name', 128);
            $table->json('work_detail')->nullable();
            $table->unsignedTinyInteger('progress_weight');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->unique(['planning_hd_id', 'sequence']);
        });

        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->foreign('planning_dt_id')->references('id')->on('trans_project_planning_dt');
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->dropForeign(['planning_dt_id']);
        });

        Schema::dropIfExists('trans_project_planning_dt');
        Schema::dropIfExists('trans_project_planning_hd');
    }
};
