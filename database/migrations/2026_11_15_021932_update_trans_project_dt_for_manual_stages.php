<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->text('work_detail')->nullable()->after('work_name');
            $table->unsignedBigInteger('project_workflow_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->unsignedBigInteger('project_workflow_id')->nullable(false)->change();
            $table->dropColumn('work_detail');
        });
    }
};
