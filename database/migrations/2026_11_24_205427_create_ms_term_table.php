<?php

use App\Traits\MasterTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template Termin: skema termin yang sering dipakai, disalin ke termin quotation lewat "Pakai Template".
 * Rancangan: docs/task/termin/README.md.
 */
return new class extends Migration
{
    use MasterTableColumns;

    public function up(): void
    {
        Schema::create('ms_term_hd', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 128);
            $table->string('category', 32)->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);
        });

        Schema::create('ms_term_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_hd_id')->constrained('ms_term_hd')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('term_name', 128);
            /** Persentase termin boleh desimal (2 digit) agar 12 termin bulanan Support Service bisa 8,33% (penyimpangan SRS no. 4). */
            $table->decimal('percentage', 5, 2);
            $table->unsignedTinyInteger('progress_threshold');
            $table->boolean('is_retention')->default(false);
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->index(['term_hd_id', 'sequence'], 'idx_term_dt_sequence');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_term_dt');
        Schema::dropIfExists('ms_term_hd');
    }
};
