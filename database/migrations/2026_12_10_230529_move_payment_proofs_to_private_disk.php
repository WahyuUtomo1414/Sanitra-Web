<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Bukti pembayaran dipindah dari disk `public` (bisa dibuka tanpa login) ke disk `local`. Path di database tetap sama.
 * Aman diulang: file yang sudah dipindah dilewati, dan file asal baru dihapus setelah salinannya dipastikan utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($public->allFiles('payments/proof') as $path) {
            if (! $private->exists($path)) {
                $private->writeStream($path, $public->readStream($path));
            }

            if (! $private->exists($path) || $private->size($path) !== $public->size($path)) {
                throw new RuntimeException("Bukti pembayaran gagal dipindah: {$path}");
            }

            $public->delete($path);
        }
    }

    /** Tidak dikembalikan ke disk public, supaya bukti pembayaran tidak terbuka lagi. */
    public function down(): void {}
};
