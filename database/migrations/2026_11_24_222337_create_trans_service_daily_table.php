<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembar Kerja Harian (satu per kontrak per tanggal) dan baris pekerjaannya.
 * Rancangan: docs/task/support-service/01-tabel.md §5.
 */
return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_service_daily_hd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('trans_service_contract');
            $table->foreignId('period_id')->constrained('trans_service_period');
            $table->date('report_date');
            $table->foreignId('operator_employee_id')->constrained('ms_employee');
            $table->text('notes')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->dateTime('verified_at')->nullable();
            $table->text('rejected_reason')->nullable();
            /** Supervisor yang menolak LKH dan waktunya. */
            $table->foreignId('rejected_by')->nullable()->constrained('users');
            $table->dateTime('rejected_at')->nullable();
            $this->addAuditColumns($table);

            $table->unique(['contract_id', 'report_date']);
            $table->index(['period_id', 'status_id']);
        });

        Schema::create('trans_service_daily_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_hd_id')->constrained('trans_service_daily_hd')->cascadeOnDelete();
            $table->foreignId('checklist_dt_id')->nullable()->constrained('ms_service_checklist_dt');
            $table->string('section', 1);
            $table->string('group_name', 128)->nullable();
            $table->unsignedSmallInteger('group_sequence');
            $table->boolean('is_single_row')->default(false);
            $table->string('task_name', 255);
            $table->unsignedSmallInteger('sequence');
            $table->string('condition', 1)->nullable();
            $table->string('work_status', 1)->nullable();
            $table->text('remarks')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->index(['daily_hd_id', 'section', 'group_sequence', 'sequence'], 'idx_service_daily_dt_order');
            $table->unique(['daily_hd_id', 'checklist_dt_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_service_daily_dt');
        Schema::dropIfExists('trans_service_daily_hd');
    }
};
