<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Periode layanan per bulan kalender; header Laporan Pemeliharaan (isinya ditarik dari LKH).
 * Rancangan: docs/task/support-service/01-tabel.md §4.
 */
return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_service_period', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('trans_service_contract');
            $table->unsignedSmallInteger('period_no');
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('sales_term_id')->unique()->constrained('trans_sales_term');
            $table->string('signed_file_path')->nullable();
            $table->string('customer_signer_name', 128)->nullable();
            $table->string('customer_signer_position', 128)->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->dateTime('closed_at')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->unique(['contract_id', 'period_no']);
            $table->index(['status_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_service_period');
    }
};
