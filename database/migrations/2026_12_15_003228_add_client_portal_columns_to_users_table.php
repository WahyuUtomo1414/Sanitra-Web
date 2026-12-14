<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun Portal Client (docs/task/portal-client/01-struktur-data.md): `client_id` terisi hanya untuk akun portal,
 * `active` untuk menonaktifkan akun portal tanpa menghapusnya. Akun internal tetap memakai `employee_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('employee_id')->constrained('ms_client')->restrictOnDelete();
            $table->boolean('active')->default(true)->after('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn('active');
        });
    }
};
