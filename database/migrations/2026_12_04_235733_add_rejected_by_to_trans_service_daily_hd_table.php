<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supervisor yang menolak LKH dan waktunya. Sebelumnya penolakan mengosongkan verified_by/verified_at,
 * sehingga tidak tercatat siapa yang menolak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_service_daily_hd', function (Blueprint $table) {
            $table->foreignId('rejected_by')->nullable()->after('rejected_reason')->constrained('users');
            $table->dateTime('rejected_at')->nullable()->after('rejected_by');
        });
    }

    public function down(): void
    {
        Schema::table('trans_service_daily_hd', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn('rejected_at');
        });
    }
};
