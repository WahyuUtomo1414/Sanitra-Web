import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { basename, dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

// File .xlsx untuk uji import (dibuat lewat PhpSpreadsheet yang sudah terpasang di vendor, lihat xlsx.php).

const SCRIPT = resolve(dirname(fileURLToPath(import.meta.url)), 'xlsx.php');

export const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

type Cell = string | number | null;

/** Tulis file .xlsx baru dari baris (baris pertama = judul kolom). */
export function writeXlsx(path: string, rows: Cell[][]): string {
  execFileSync('php', [SCRIPT, path, JSON.stringify({ rows })]);
  return path;
}

/** Salin file .xlsx lalu ubah sel tertentu, contoh { C2: '45', D3: '2030-01-01' }. */
export function editXlsx(source: string, path: string, cells: Record<string, Cell>): string {
  execFileSync('php', [SCRIPT, path, JSON.stringify({ from: source, cells })]);
  return path;
}

/** Payload setInputFiles untuk file di disk dengan tipe .xlsx. Nama default = nama file, agar unggahan berurutan tidak dianggap file yang sama. */
export function xlsxPayload(path: string, name = basename(path)): { name: string; mimeType: string; buffer: Buffer } {
  return { name, mimeType: XLSX_MIME, buffer: readFileSync(path) };
}

/** File berekstensi .xlsx tetapi isinya bukan Excel (mis. file rusak atau salah simpan). */
export function corruptXlsx(name = 'rusak.xlsx'): { name: string; mimeType: string; buffer: Buffer } {
  return { name, mimeType: XLSX_MIME, buffer: Buffer.from('ini bukan file excel') };
}
