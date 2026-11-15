<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\RoleName;
use App\Models\MsBastItem;
use App\Models\MsBastTemplate;
use App\Models\MsBastTemplateDt;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BastSeeder extends SanitraSeeder
{
    public function run(): void
    {
        $previousUser = Auth::user();

        try {
            if ($previousUser === null) {
                Auth::setUser(User::role(RoleName::SuperAdmin->value)->firstOrFail());
            }

            DB::transaction(function (): void {
                $template = MsBastTemplate::withTrashed()->updateOrCreate(
                    ['code' => 'BAST-PEKERJAAN'],
                    [
                        'name' => 'BAST Pekerjaan',
                        'document_title' => 'Berita Acara Serah Terima Pekerjaan',
                        'description' => 'Template contoh untuk pemeriksaan serah terima pekerjaan.',
                        'active' => true,
                        'deleted_at' => null,
                    ],
                );

                foreach ([
                    ['Seluruh pekerjaan telah selesai sesuai lingkup', true, false],
                    ['Dokumen pendukung telah diserahkan', true, false],
                    ['Hasil pekerjaan telah diperiksa', true, false],
                    ['Dokumentasi kondisi saat serah terima', false, true],
                ] as $index => [$question, $required, $allowPhoto]) {
                    $item = MsBastItem::withTrashed()->firstOrNew(['question' => $question]);
                    $item->code ??= $this->codeService->next(AutoCodePrefix::MsBastItem);
                    $item->fill(['allow_photo' => $allowPhoto, 'active' => true, 'deleted_at' => null])->save();

                    MsBastTemplateDt::withTrashed()->updateOrCreate(
                        ['template_id' => $template->id, 'bast_item_id' => $item->id],
                        ['sequence' => $index + 1, 'is_required' => $required, 'active' => true, 'deleted_at' => null],
                    );
                }
            });
        } finally {
            if ($previousUser === null) {
                Auth::forgetGuards();
            }
        }
    }
}
