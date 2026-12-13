<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template pada dokumen BAST dan isian butir pemeriksaan per dokumen (SRS v2.0 §3.9.3).
 * BAST lama tanpa template tetap sah: template_id kosong dan tidak punya butir.
 */
return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::table('trans_bast', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->after('project_dt_id')->constrained('ms_bast_template');
            $table->string('document_title', 255)->nullable()->after('template_id');
        });

        Schema::create('trans_bast_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')->constrained('trans_bast')->cascadeOnDelete();
            $table->foreignId('bast_item_id')->constrained('ms_bast_item');
            $table->unsignedSmallInteger('sequence');
            $table->string('question', 255);
            $table->boolean('is_required');
            $table->boolean('allow_photo');
            $table->string('answer', 10)->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $this->addAuditColumns($table, false);

            $table->unique(['bast_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_bast_dt');

        Schema::table('trans_bast', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
            $table->dropColumn('document_title');
        });
    }
};
