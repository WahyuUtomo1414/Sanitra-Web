<?php

namespace App\Services\Project;

use App\Enums\Status\PlanningStatus;
use App\Exports\ProjectPlanningExport;
use App\Imports\ProjectPlanningSheetImport;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Import planning dari Excel (06 §6.3): Upload → Validasi → Pratinjau → Simpan. `parse()` tidak menyimpan
 * apa pun; `apply()` mengganti seluruh isi planning Draft dalam satu transaksi dan hanya bila tidak ada error.
 *
 * @phpstan-type ImportRow array{line: int, number: string, name: string, weight: ?int, start: ?string, end: ?string, points: list<string>, notes: ?string, isSub: bool, errors: list<string>}
 */
class ImportProjectPlanningService
{
    public function __construct(private SaveProjectPlanningService $save) {}

    /**
     * @return array{rows: list<ImportRow>, errors: list<string>, totalWeight: int}
     */
    public function parse(string $path, TransProjectPlanningHd $planning): array
    {
        $sheet = new ProjectPlanningSheetImport;

        try {
            Excel::import($sheet, $path);
        } catch (Throwable) {
            return ['rows' => [], 'errors' => ['File tidak bisa dibaca. Pakai file .xlsx dari tombol Unduh Excel.'], 'totalWeight' => 0];
        }

        $raw = $sheet->rows;
        $header = array_map(fn (mixed $cell): string => trim((string) $cell), $raw[0] ?? []);
        if (array_slice($header, 0, 5) !== array_slice(ProjectPlanningExport::HEADINGS, 0, 5)) {
            return ['rows' => [], 'errors' => ['Judul kolom harus: '.implode(', ', ProjectPlanningExport::HEADINGS).'.'], 'totalWeight' => 0];
        }

        return $this->validate(array_slice($raw, 1), $planning->project);
    }

    /**
     * @param  list<list<mixed>>  $lines
     * @return array{rows: list<ImportRow>, errors: list<string>, totalWeight: int}
     */
    private function validate(array $lines, TransProjectHd $project): array
    {
        $projectStart = $project->start_date->toDateString();
        $projectEnd = $project->end_date->toDateString();
        $rows = [];
        $stageNumber = 0;
        $subNumber = 0;

        foreach ($lines as $index => $cells) {
            if (collect($cells)->every(fn (mixed $cell): bool => blank($cell))) {
                continue;
            }

            $errors = [];
            $number = trim((string) ($cells[0] ?? ''));
            $name = trim((string) ($cells[1] ?? ''));
            $isSub = str_contains($number, '.');

            if (! preg_match('/^\d+(\.\d+)?$/', $number)) {
                $errors[] = 'No harus berbentuk 1 atau 1.1.';
            } elseif ($isSub) {
                [$parent, $child] = array_map('intval', explode('.', $number));
                if ($stageNumber === 0 || $parent !== $stageNumber) {
                    $errors[] = sprintf('Sub-pekerjaan %s tidak berada di bawah tahap %d.', $number, $parent);
                } elseif ($child !== $subNumber + 1) {
                    $errors[] = sprintf('No tidak urut: seharusnya %d.%d.', $stageNumber, $subNumber + 1);
                }
                $subNumber = $child;
            } else {
                if ((int) $number !== $stageNumber + 1) {
                    $errors[] = sprintf('No tidak urut: seharusnya %d.', $stageNumber + 1);
                }
                $stageNumber = (int) $number;
                $subNumber = 0;
            }

            if ($name === '') {
                $errors[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($name) > 128) {
                $errors[] = 'Nama maksimal 128 karakter.';
            }

            $weightCell = $cells[2] ?? null;
            $weight = null;
            if (! $isSub) {
                if (! is_numeric($weightCell) || (int) $weightCell != $weightCell || (int) $weightCell < 1 || (int) $weightCell > 100) {
                    $errors[] = 'Bobot tahap harus bilangan bulat 1–100.';
                } else {
                    $weight = (int) $weightCell;
                }
            } elseif (filled($weightCell)) {
                $errors[] = 'Bobot sub-pekerjaan dikosongkan (dihitung otomatis dari tahap).';
            }

            $start = $this->date($cells[3] ?? null, 'Mulai', $errors);
            $end = $this->date($cells[4] ?? null, 'Selesai', $errors);
            foreach (['Mulai' => $start, 'Selesai' => $end] as $label => $date) {
                if ($date !== null && ($date < $projectStart || $date > $projectEnd)) {
                    $errors[] = sprintf('%s di luar periode project.', $label);
                }
            }
            if ($start !== null && $end !== null && $end < $start) {
                $errors[] = 'Selesai sebelum Mulai.';
            }

            $rows[] = [
                'line' => $index + 2,
                'number' => $number,
                'name' => $name,
                'weight' => $weight,
                'start' => $start,
                'end' => $end,
                'points' => collect(explode('|', (string) ($cells[5] ?? '')))->map(fn (string $point): string => trim($point))->filter()->values()->all(),
                'notes' => filled($cells[6] ?? null) ? trim((string) $cells[6]) : null,
                'isSub' => $isSub,
                'errors' => $errors,
            ];
        }

        $errors = collect($rows)->filter(fn (array $row): bool => $row['errors'] !== [])
            ->map(fn (array $row): string => sprintf('Baris %d (%s): %s', $row['line'], $row['number'] ?: '-', implode(' ', $row['errors'])))
            ->values()->all();

        if ($rows === []) {
            $errors[] = 'File tidak berisi tahap.';
        }

        $total = (int) collect($rows)->where('isSub', false)->sum('weight');
        if ($rows !== [] && $total !== 100) {
            $errors[] = sprintf('Total bobot tahap %d%%, harus 100%%.', $total);
        }

        return ['rows' => $rows, 'errors' => $errors, 'totalWeight' => $total];
    }

    /** @param  list<string>  $errors */
    private function date(mixed $value, string $label, array &$errors): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }

        // Tanggal yang diketik sebagai teks: 05/12/2026, 5-12-2026, atau 2026-12-05.
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', trim((string) $value), $parts) === 1) {
            [, $day, $month, $year] = array_map('intval', $parts);
        } elseif (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', trim((string) $value), $parts) === 1) {
            [, $year, $month, $day] = array_map('intval', $parts);
        }

        if (isset($year, $month, $day) && checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        $errors[] = sprintf('%s harus tanggal, contoh 05/12/2026 (tanggal/bulan/tahun).', $label);

        return null;
    }

    /**
     * Ganti seluruh isi planning Draft dengan baris hasil parse(). Pada revisi, baris yang nama dan tahap induknya
     * sama dengan baris lama tetap terhubung (`revised_from_id`) sehingga status pelaksanaannya terbawa.
     *
     * @param  list<ImportRow>  $rows
     */
    public function apply(TransProjectPlanningHd $planning, array $rows): int
    {
        if ($rows === [] || collect($rows)->contains(fn (array $row): bool => $row['errors'] !== [])) {
            throw new DomainException('Masih ada error. Perbaiki file lalu import ulang.');
        }

        return DB::transaction(function () use ($planning, $rows): int {
            $planning = TransProjectPlanningHd::query()->with('status')->lockForUpdate()->findOrFail($planning->getKey());
            if ($planning->status?->code !== PlanningStatus::Draft->value) {
                throw new DomainException('Planning final tidak dapat diubah.');
            }

            $old = $planning->stages()->get();
            $oldKey = fn (TransProjectPlanningDt $stage): string => mb_strtolower(($stage->parent?->work_name ?? '').'|'.$stage->work_name);
            $revisedFrom = $old->mapWithKeys(fn (TransProjectPlanningDt $stage): array => [$oldKey($stage) => $stage->revised_from_id])->all();

            // Hapus isi lama lewat service (menjaga aturan revisi: baris yang sudah selesai/ditagih tidak boleh hilang).
            $kept = [];
            foreach ($rows as $row) {
                $kept[] = mb_strtolower(($row['isSub'] ? $this->parentName($rows, $row) : '').'|'.$row['name']);
            }
            foreach ($old->whereNull('parent_id') as $stage) {
                $this->save->deleteStageForImport($planning, $stage, $kept);
            }

            $parentId = null;
            $parentName = '';
            foreach ($rows as $row) {
                $stage = $this->save->saveStage($planning, [
                    'parent_id' => $row['isSub'] ? $parentId : null,
                    'work_name' => $row['name'],
                    'progress_weight' => $row['weight'],
                    'start_date' => $row['start'],
                    'end_date' => $row['end'],
                    'work_detail' => $row['points'],
                    'notes' => $row['notes'],
                ]);

                $key = mb_strtolower(($row['isSub'] ? $parentName : '').'|'.$row['name']);
                if (($revisedFrom[$key] ?? null) !== null) {
                    $stage->update(['revised_from_id' => $revisedFrom[$key]]);
                }

                if (! $row['isSub']) {
                    $parentId = $stage->id;
                    $parentName = $row['name'];
                }
            }

            return count($rows);
        });
    }

    /**
     * @param  list<ImportRow>  $rows
     * @param  ImportRow  $row
     */
    private function parentName(array $rows, array $row): string
    {
        $parentNumber = explode('.', $row['number'])[0];

        return collect($rows)->first(fn (array $candidate): bool => $candidate['number'] === $parentNumber)['name'] ?? '';
    }
}
