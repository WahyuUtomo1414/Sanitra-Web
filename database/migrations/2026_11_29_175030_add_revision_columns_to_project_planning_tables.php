<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi planning Konstruksi (docs/task/konstruksi-bertingkat/06-kemudahan-input.md §6.2).
 * - revision_reason: alasan membuat versi baru (wajib untuk versi > 1).
 * - revised_from_id: baris versi sebelumnya yang disalin, untuk menyesuaikan tahap pelaksanaan saat revisi difinalisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_planning_hd', function (Blueprint $table): void {
            $table->text('revision_reason')->nullable()->after('notes');
        });

        Schema::table('trans_project_planning_dt', function (Blueprint $table): void {
            $table->foreignId('revised_from_id')->nullable()->after('parent_id')
                ->constrained('trans_project_planning_dt')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_planning_dt', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('revised_from_id');
        });

        Schema::table('trans_project_planning_hd', function (Blueprint $table): void {
            $table->dropColumn('revision_reason');
        });
    }
};
