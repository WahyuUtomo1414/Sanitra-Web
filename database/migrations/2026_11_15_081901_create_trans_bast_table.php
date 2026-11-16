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
        Schema::create('trans_bast', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->date('transaction_date');
            $table->string('ref_type', 50);
            $table->unsignedBigInteger('ref_id');
            $table->foreignId('project_dt_id')->nullable()->constrained('trans_project_dt');
            $table->foreignId('client_id')->constrained('ms_client');
            $table->string('work_name', 255);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->text('work_report')->nullable();
            $table->string('place', 128);
            $table->foreignId('handover_by')->constrained('ms_employee');
            $table->string('receiver_name', 128);
            $table->string('receiver_position', 128)->nullable();
            $table->string('signed_file_path')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['ref_type', 'ref_id']);
            $table->index(['status_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_bast');
    }
};
