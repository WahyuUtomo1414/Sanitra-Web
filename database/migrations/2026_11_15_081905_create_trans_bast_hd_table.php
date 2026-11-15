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
        Schema::create('trans_bast_hd', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->date('transaction_date');
            $table->string('ref_type', 50);
            $table->unsignedBigInteger('ref_id');
            $table->foreignId('template_id')->constrained('ms_bast_template');
            $table->foreignId('client_id')->constrained('ms_client');
            $table->foreignId('handover_by')->constrained('ms_employee');
            $table->string('receiver_name', 128);
            $table->string('receiver_position', 128);
            $table->string('signed_file_path')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);
            $table->index(['ref_type', 'ref_id']);
            $table->index(['status_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_bast_hd');
    }
};
