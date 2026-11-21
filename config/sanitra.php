<?php

return [
    'vat_rate' => env('SANITRA_VAT_RATE'),

    /*
    | Fitur addendum yang dikerjakan lebih dulu tetapi dimatikan secara bawaan.
    | Planning dan Kurva S Konstruksi dinyalakan setelah quotation baru disetujui.
    */
    'features' => [
        'construction_planning' => (bool) env('SANITRA_FEATURE_CONSTRUCTION_PLANNING', false),
    ],
];
