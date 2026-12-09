<?php

return [
    'vat_rate' => env('SANITRA_VAT_RATE'),

    /*
     * Sementara untuk uji manual (7 Desember 2026): izinkan tanggal selesai tahap Konstruksi di masa depan.
     * Matikan (hapus atau false) sebelum produksi.
     */
    'allow_future_completion_date' => (bool) env('SANITRA_ALLOW_FUTURE_COMPLETION_DATE', false),

    /*
     * Berkas jam palsu untuk E2E real case, diisi tests/e2e/start-server.sh. Diabaikan bila APP_ENV bukan testing.
     */
    'e2e_clock_file' => env('SANITRA_E2E_CLOCK_FILE'),
];
