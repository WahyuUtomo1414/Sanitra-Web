<?php

namespace App\Exports;

use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Unduh planning dalam format template import (06 §6.3). No `1` = tahap, `1.1` = sub-pekerjaan;
 * Bobot hanya di tahap; poin dipisah " | ". Tanggal format YYYY-MM-DD.
 */
class ProjectPlanningExport implements FromArray, WithColumnWidths, WithHeadings, WithStyles
{
    public const HEADINGS = ['No', 'Nama', 'Bobot', 'Mulai', 'Selesai', 'Poin', 'Catatan'];

    public const POINT_SEPARATOR = ' | ';

    public function __construct(private TransProjectPlanningHd $planning) {}

    /** @return list<list<string|int|null>> */
    public function array(): array
    {
        $stages = $this->planning->stages()->get();
        $numbers = TransProjectPlanningDt::displayNumbers($stages);

        return $stages->map(fn (TransProjectPlanningDt $stage): array => [
            $numbers[$stage->id] ?? (string) $stage->sequence,
            $stage->work_name,
            $stage->parent_id === null ? $stage->progress_weight : null,
            $stage->start_date?->toDateString(),
            $stage->end_date?->toDateString(),
            filled($stage->work_detail) ? implode(self::POINT_SEPARATOR, $stage->work_detail) : null,
            $stage->notes,
        ])->values()->all();
    }

    /** @return list<string> */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /** @return array<string, int> */
    public function columnWidths(): array
    {
        return ['A' => 8, 'B' => 40, 'C' => 8, 'D' => 12, 'E' => 12, 'F' => 60, 'G' => 40];
    }

    /** @return array<int, array<string, mixed>> */
    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');

        return [1 => ['font' => ['bold' => true]]];
    }
}
