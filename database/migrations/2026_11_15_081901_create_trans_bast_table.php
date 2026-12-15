<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dokumen BAST dan isian butir pemeriksaannya (SRS v2.0 §3.9.3).
 * BAST Langsung tanpa template: template_id kosong dan tidak punya butir.
 * FK template_id dan trans_bast_dt.bast_item_id ditambah di create_ms_bast_template_table (tabel master BAST dibuat belakangan).
 */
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
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('document_title', 255)->nullable();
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

        Schema::create('trans_bast_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')->constrained('trans_bast')->cascadeOnDelete();
            $table->unsignedBigInteger('bast_item_id');
            $table->unsignedSmallInteger('sequence');
            $table->string('question', 255);
            $table->boolean('is_required');
            $table->boolean('allow_photo');
            $table->string('answer', 10)->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->unique(['bast_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_bast_dt');
        Schema::dropIfExists('trans_bast');
    }
};
