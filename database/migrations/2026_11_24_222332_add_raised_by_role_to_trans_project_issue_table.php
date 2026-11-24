<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Role pembuat kendala. Project Support Service: kendala hanya diselesaikan role yang sama (atau Super Admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_issue', function (Blueprint $table) {
            $table->string('raised_by_role', 32)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_issue', function (Blueprint $table) {
            $table->dropColumn('raised_by_role');
        });
    }
};
