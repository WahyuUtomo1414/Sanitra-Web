<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->foreignId('planning_dt_id')->nullable()->after('project_workflow_id')
                ->constrained('trans_project_planning_dt');
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->dropConstrainedForeignId('planning_dt_id');
        });
    }
};
