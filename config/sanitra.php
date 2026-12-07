<?php

return [
    'vat_rate' => env('SANITRA_VAT_RATE'),

    /*
     * Sementara untuk uji manual (7 Desember 2026): izinkan tanggal selesai tahap Konstruksi di masa depan.
     * Matikan (hapus atau false) sebelum produksi.
     */
    'allow_future_completion_date' => (bool) env('SANITRA_ALLOW_FUTURE_COMPLETION_DATE', false),
];
