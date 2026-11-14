<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ms_project_workflow', function (Blueprint $table) {
            $table->text('work_detail')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('ms_project_workflow', function (Blueprint $table) {
            $table->dropColumn('work_detail');
        });
    }
};
