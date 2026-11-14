<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_monitoring', function (Blueprint $table) {
            $table->unsignedBigInteger('project_dt_id')->nullable()->change();
        });

        DB::table('trans_project_monitoring')->where('log_type', 'status_change')->update(['log_type' => 'status']);
    }

    public function down(): void
    {
        Schema::table('trans_project_monitoring', function (Blueprint $table) {
            $table->unsignedBigInteger('project_dt_id')->nullable(false)->change();
        });
    }
};
