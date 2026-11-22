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
        Schema::create('trans_project_planning_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_hd_id')->constrained('trans_project_planning_hd');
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
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_project_planning_dt');
    }
};
