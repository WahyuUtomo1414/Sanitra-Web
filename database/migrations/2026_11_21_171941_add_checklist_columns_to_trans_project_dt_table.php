<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom checklist tahap Konstruksi (paket A). Centang disimpan sebagai status tahap `completed`;
     * tidak ada kolom `is_checked` (keputusan teknis no. 2 di docs/riwayat/bisnis-type/konstruksi.md §6).
     */
    public function up(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->date('checked_at')->nullable()->after('end_date');
            $table->foreignId('checked_by')->nullable()->after('checked_at')->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_dt', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checked_by');
            $table->dropColumn('checked_at');
        });
    }
};
