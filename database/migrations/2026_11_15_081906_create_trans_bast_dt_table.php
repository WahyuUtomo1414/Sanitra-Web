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
        Schema::create('trans_bast_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_hd_id')->constrained('trans_bast_hd');
            $table->foreignId('bast_item_id')->constrained('ms_bast_item');
            $table->unsignedInteger('sequence');
            $table->string('question', 255);
            $table->boolean('is_required');
            $table->boolean('allow_photo');
            $table->string('answer', 10)->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $this->addAuditColumns($table, withStatus: false);
            $table->unique(['bast_hd_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_bast_dt');
    }
};
