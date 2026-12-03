<?php

use App\Exports\FormulaSafeValueBinder;

/*
 * Hanya menimpa sebagian konfigurasi Laravel Excel; kunci lain memakai bawaan paket
 * (mergeConfigFrom menggabungkan per kunci tingkat atas).
 */
return [
    'value_binder' => [
        'default' => FormulaSafeValueBinder::class,
    ],
];
