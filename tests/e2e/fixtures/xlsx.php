<?php

/**
 * Pembuat file .xlsx untuk E2E (tests/e2e/fixtures/xlsx.ts). Dipanggil dari Node, bukan dari aplikasi.
 *
 *   php xlsx.php out.xlsx '{"rows": [["Nama", "Email"], ["A", "a@x.test"]]}'          file baru dari baris
 *   php xlsx.php out.xlsx '{"from": "in.xlsx", "cells": {"C2": "45", "D3": null}}'   salin file lalu ubah sel
 *
 * Semua nilai ditulis sebagai teks agar angka seperti nol di depan nomor telepon tidak hilang.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

require __DIR__.'/../../../vendor/autoload.php';

[$script, $output, $json] = $argv + [null, null, null];
if ($output === null || $json === null) {
    fwrite(STDERR, "Pemakaian: php xlsx.php out.xlsx '<json>'\n");
    exit(1);
}

/** @var array{rows?: list<list<string|int|null>>, from?: string, cells?: array<string, string|int|null>} $spec */
$spec = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

if (isset($spec['from'])) {
    $spreadsheet = IOFactory::load($spec['from']);
} else {
    $spreadsheet = new Spreadsheet;
}
$sheet = $spreadsheet->getActiveSheet();

foreach ($spec['rows'] ?? [] as $rowIndex => $row) {
    foreach ($row as $columnIndex => $value) {
        $sheet->setCellValueExplicit([$columnIndex + 1, $rowIndex + 1], $value === null ? '' : (string) $value, DataType::TYPE_STRING);
    }
}

foreach ($spec['cells'] ?? [] as $coordinate => $value) {
    $sheet->setCellValueExplicit($coordinate, $value === null ? '' : (string) $value, DataType::TYPE_STRING);
}

IOFactory::createWriter($spreadsheet, 'Xlsx')->save($output);
