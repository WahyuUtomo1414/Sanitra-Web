<?php

use App\Models\TransProjectHd;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Progres tepat (desimal, mis. 7,5) disimpan, bukan dihitung ulang dari semua tahap di setiap tampilan
 * (laporan analisa 6 Des §1.2/D6). Kolom bulat progress_percentage tetap dipakai untuk ambang termin dan log
 * monitoring, jadi aturan tagih tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trans_project_hd', function (Blueprint $table) {
            $table->decimal('progress_exact', 5, 2)->default(0)->after('progress_percentage');
        });

        TransProjectHd::withTrashed()->with('projectType')->chunkById(100, function ($projects): void {
            foreach ($projects as $project) {
                $project->forceFill(['progress_exact' => $project->computeExactProgress()])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('trans_project_hd', function (Blueprint $table) {
            $table->dropColumn('progress_exact');
        });
    }
};
