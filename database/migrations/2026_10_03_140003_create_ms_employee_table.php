<?php

use App\Traits\MasterTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MasterTableColumns;

    public function up(): void
    {
        Schema::create('ms_employee', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name', 128);
            $table->string('position', 128);
            $table->foreignId('company_id')->constrained('ms_company');
            $table->string('email', 128);
            $table->string('phone', 18);
            $this->addAuditColumns($table);
        });

        Schema::table('ms_company', function (Blueprint $table) {
            $table->foreign('pic_employee_id')->references('id')->on('ms_employee');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('employee_id')->references('id')->on('ms_employee');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
        });

        Schema::table('ms_company', function (Blueprint $table) {
            $table->dropForeign(['pic_employee_id']);
        });

        Schema::dropIfExists('ms_employee');
    }
};
