<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_project_planning_hd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_hd_id')->constrained('trans_project_hd');
            $table->unsignedSmallInteger('version')->default(1);
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $this->addAuditColumns($table);

            $table->unique(['project_hd_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_project_planning_hd');
    }
};
