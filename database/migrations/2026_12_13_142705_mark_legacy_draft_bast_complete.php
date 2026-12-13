<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BAST lama (sebelum ada template) tidak punya butir pemeriksaan, jadi tidak ada yang perlu diisi.
 * Yang masih Draft dijadikan Lengkap supaya tetap dapat dicetak dan diunggah seperti sebelumnya.
 * Status `complete` sudah ada di ms_status sejak rancangan awal; StatusSeeder mengaktifkannya lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $statusId = fn (string $code): ?int => DB::table('ms_status')->where('type', 'bast')->where('code', $code)->value('id');
        $draftId = $statusId('draft');
        $completeId = $statusId('complete');

        if ($draftId === null || $completeId === null) {
            return;
        }

        DB::table('trans_bast')->whereNull('template_id')->where('status_id', $draftId)->update(['status_id' => $completeId]);
    }

    public function down(): void
    {
        //
    }
};
