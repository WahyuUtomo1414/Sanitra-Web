<?php

use App\Exports\MasterDataTemplateExport;
use Illuminate\Filesystem\ServeFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::redirect('/', '/dashboard/login');

// File privat (disk local). ServeFile menolak tautan tanpa tanda tangan atau yang sudah lewat masa berlakunya.
Route::get('/berkas', fn (Request $request) => (new ServeFile('local', config('filesystems.disks.local'), app()->isProduction()))(
    $request, $request->string('path')->toString(),
))->name('private-file');

Route::get('/import/template/{entity}', function (string $entity) {
    abort_unless(auth()->user()?->can('Access:ImportMasterData') ?? false, 403);

    $allowed = ['company', 'employee', 'client', 'item_category', 'item', 'bank_account'];
    abort_if(! in_array($entity, $allowed, true), 404);

    $labels = [
        'company' => 'template-perusahaan',
        'employee' => 'template-karyawan',
        'client' => 'template-client',
        'item_category' => 'template-kategori-item',
        'item' => 'template-item',
        'bank_account' => 'template-rekening-bank',
    ];

    return Excel::download(
        MasterDataTemplateExport::forEntity($entity),
        $labels[$entity].'.xlsx',
    );
})->middleware(['web', 'auth'])->name('import.template');
