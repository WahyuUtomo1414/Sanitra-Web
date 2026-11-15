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
        Schema::create('ms_bast_item', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('question', 255);
            $table->text('description')->nullable();
            $table->boolean('allow_photo')->default(false);
            $this->addAuditColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_bast_item');
    }
};
