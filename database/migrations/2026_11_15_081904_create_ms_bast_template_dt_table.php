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
        Schema::create('ms_bast_template_dt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('ms_bast_template');
            $table->foreignId('bast_item_id')->constrained('ms_bast_item');
            $table->unsignedInteger('sequence');
            $table->boolean('is_required')->default(true);
            $this->addAuditColumns($table);
            $table->unique(['template_id', 'bast_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_bast_template_dt');
    }
};
