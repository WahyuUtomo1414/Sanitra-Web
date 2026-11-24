<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persentase termin boleh desimal (2 digit) agar 12 termin bulanan Support Service bisa 8,33%.
 * Penyimpangan SRS no. 4 (docs/srs.md). Nilai lama tetap sah sebagai desimal.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private const TABLES = ['trans_sales_term', 'trans_sales_invoice_dt', 'ms_term_dt'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('percentage', 5, 2)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedTinyInteger('percentage')->change();
            });
        }
    }
};
