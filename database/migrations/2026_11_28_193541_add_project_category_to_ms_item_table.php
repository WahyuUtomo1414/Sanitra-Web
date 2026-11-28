<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alur kerja (ProjectCategory) tempat item boleh dipakai di quotation. Null = semua alur kerja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ms_item', function (Blueprint $table): void {
            $table->string('project_category', 32)->nullable()->after('item_category_id');
        });
    }

    public function down(): void
    {
        Schema::table('ms_item', function (Blueprint $table): void {
            $table->dropColumn('project_category');
        });
    }
};
