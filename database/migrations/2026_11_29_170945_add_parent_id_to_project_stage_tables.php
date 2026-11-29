<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap bertingkat 2 level untuk alur kerja Konstruksi (docs/task/konstruksi-bertingkat/01-struktur-data.md).
 * Baris dengan parent_id = sub-pekerjaan; kosong = tahap. Konsultan selalu kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ms_project_workflow', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('type_id')
                ->constrained('ms_project_workflow')->nullOnDelete();
        });

        Schema::table('trans_project_planning_dt', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('planning_hd_id')
                ->constrained('trans_project_planning_dt')->cascadeOnDelete();
        });

        Schema::table('trans_project_dt', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('project_hd_id')
                ->constrained('trans_project_dt')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['trans_project_dt', 'trans_project_planning_dt', 'ms_project_workflow'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('parent_id');
            });
        }
    }
};
