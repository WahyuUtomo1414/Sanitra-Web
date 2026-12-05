<?php

/*
 * Hanya pengaturan Filament yang berbeda dari bawaan; kunci lain tetap dari config paket
 * (vendor/filament/support/config/filament.php) karena digabung lewat mergeConfigFrom.
 */
return [

    /*
     * Sejak Filament 5.12 notifikasi ("Data berhasil dibuat", dll.) dititipkan di cache agar tetap tampil
     * setelah pindah halaman. null = cache bawaan aplikasi (database/redis). Server E2E memakai cache
     * array untuk rate limiter login, jadi notifikasinya diarahkan ke store lain lewat FILAMENT_CACHE_STORE.
     */
    'cache_store' => env('FILAMENT_CACHE_STORE'),

];
