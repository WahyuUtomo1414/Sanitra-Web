<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin foto pindah dari butir master ke baris template (18 Desember 2026), sama seperti tanda Wajib, supaya diatur
 * di tabel template. Nilai awal disalin dari butir master sehingga butir yang tadinya boleh foto tetap boleh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ms_bast_template_dt', function (Blueprint $table) {
            $table->boolean('allow_photo')->default(false)->after('is_required');
        });

        DB::table('ms_bast_template_dt')
            ->whereIn('bast_item_id', DB::table('ms_bast_item')->where('allow_photo', true)->select('id'))
            ->update(['allow_photo' => true]);
    }

    public function down(): void
    {
        Schema::table('ms_bast_template_dt', function (Blueprint $table) {
            $table->dropColumn('allow_photo');
        });
    }
};
