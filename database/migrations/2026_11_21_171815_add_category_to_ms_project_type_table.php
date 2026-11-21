<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ms_project_type', function (Blueprint $table) {
            $table->string('category', 32)->nullable()->after('name');
        });

        DB::table('ms_project_type')->where('name', 'Konsultan')->update(['category' => 'konsultan']);
    }

    public function down(): void
    {
        Schema::table('ms_project_type', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
