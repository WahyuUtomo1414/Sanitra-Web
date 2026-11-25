<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kontrak layanan Support Service dan operator lapangannya.
 * Rancangan: docs/task/support-service/01-tabel.md §3.
 */
return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_service_contract', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->date('transaction_date');
            $table->foreignId('project_hd_id')->unique()->constrained('trans_project_hd');
            $table->string('location', 255);
            $table->string('service_type', 16);
            $table->json('service_days')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('period_count');
            $table->foreignId('supervisor_employee_id')->nullable()->constrained('ms_employee');
            $table->date('renewal_reminder_date');
            $table->dateTime('renewal_reminded_at')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['status_id', 'transaction_date']);
            $table->index(['renewal_reminder_date', 'renewal_reminded_at'], 'idx_service_contract_renewal');
        });

        Schema::create('trans_service_contract_operator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('trans_service_contract');
            $table->foreignId('employee_id')->constrained('ms_employee');
            $table->boolean('is_primary')->default(false);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->index(['contract_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_service_contract_operator');
        Schema::dropIfExists('trans_service_contract');
    }
};
