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
        Schema::create('trans_project_issue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_hd_id')->constrained('trans_project_hd');
            $table->foreignId('project_dt_id')->nullable()->constrained('trans_project_dt');
            $table->date('issue_date');
            $table->text('description');
            /** Role pembuat kendala. Project Support Service: kendala hanya diselesaikan role yang sama (atau Super Admin). */
            $table->string('raised_by_role', 32)->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->text('resolution_notes')->nullable();
            $this->addAuditColumns($table);
            $table->index(['project_hd_id', 'status_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_project_issue');
    }
};
