<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda termin retensi, disalin dari Template Termin. Tidak mengubah pemicu tagih (tetap threshold progres).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_sales_term', function (Blueprint $table) {
            $table->boolean('is_retention')->default(false)->after('progress_threshold');
        });
    }

    public function down(): void
    {
        Schema::table('trans_sales_term', function (Blueprint $table) {
            $table->dropColumn('is_retention');
        });
    }
};
