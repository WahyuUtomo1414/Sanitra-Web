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
        Schema::create('trans_project_hd', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->date('transaction_date');
            $table->foreignId('order_hd_id')->unique()->constrained('trans_sales_order_hd');
            $table->foreignId('client_id')->constrained('ms_client');
            $table->foreignId('company_id')->constrained('ms_company');
            $table->foreignId('project_type_id')->constrained('ms_project_type');
            $table->foreignId('pic_employee_id')->constrained('ms_employee');
            $table->string('project_name', 128);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            /** Progres tepat (desimal, mis. 7,5). progress_percentage (bulat) tetap dipakai untuk ambang termin dan log monitoring. */
            $table->decimal('progress_exact', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['status_id', 'transaction_date']);
        });

        Schema::create('trans_project_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_hd_id')->constrained('trans_project_hd');
            /** Tahap bertingkat 2 level (Konstruksi): terisi = sub-pekerjaan, kosong = tahap. */
            $table->foreignId('parent_id')->nullable()->constrained('trans_project_dt')->restrictOnDelete();
            /** Kosong untuk tahap yang ditambah manual. */
            $table->foreignId('project_workflow_id')->nullable()->constrained('ms_project_workflow');
            // FK ke trans_project_planning_dt ditambah di migration create_trans_project_planning_hd_table (tabel itu dibuat belakangan).
            $table->unsignedBigInteger('planning_dt_id')->nullable();
            $table->unsignedInteger('sequence');
            $table->string('work_name', 128);
            $table->json('work_detail')->nullable();
            $table->unsignedTinyInteger('progress_weight');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            /** Checklist tahap Konstruksi. Centang disimpan sebagai status tahap `completed`, tanpa kolom `is_checked`. */
            $table->date('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->boolean('editable')->default(true);
            $this->addAuditColumns($table);

            $table->unique(['project_hd_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_project_dt');
        Schema::dropIfExists('trans_project_hd');
    }
};
