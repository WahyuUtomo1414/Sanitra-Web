<?php

namespace App\Services\ServiceContract;

use App\Enums\ServiceChecklistSection;
use App\Enums\ServiceCondition;
use App\Enums\ServiceWorkStatus;
use App\Models\TransServiceDailyDt;
use App\Models\TransServiceDailyHd;
use Illuminate\Support\Collection;

/**
 * Menyusun isi LKH seperti lembar kertas Sanitra (Berkas/Draft/Dari Klien/Lembar Kerja Harian): bagian A–D, grup
 * bernomor 1, 2, ..., pekerjaan berhuruf a, b, ..., lalu kolom Kondisi N/K/R dan Status S/B. Dipakai halaman Lihat LKH.
 */
class BuildDailyReportSheetService
{
    /**
     * @return list<array{code: string, label: string, groups: list<array{number: ?int, name: ?string, rows: list<array{letter: ?string, task: string, condition: ?string, conditionLabel: ?string, workStatus: ?string, workStatusLabel: ?string, remarks: ?string}>}>}>
     */
    public function sections(TransServiceDailyHd $report): array
    {
        $details = $report->relationLoaded('details') ? $report->details : $report->details()->get();

        return $details
            ->groupBy(fn (TransServiceDailyDt $detail): string => $detail->section->value)
            ->sortKeys()
            ->map(fn (Collection $rows, string $section): array => [
                'code' => $section,
                'label' => ServiceChecklistSection::from($section)->label(),
                'groups' => $this->groups($rows),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{normal: int, kurang: int, rusak: int, belum: int, total: int}
     */
    public function summary(TransServiceDailyHd $report): array
    {
        $details = $report->relationLoaded('details') ? $report->details : $report->details()->get();

        return [
            'normal' => $details->where('condition', ServiceCondition::Normal)->count(),
            'kurang' => $details->where('condition', ServiceCondition::Kurang)->count(),
            'rusak' => $details->where('condition', ServiceCondition::Rusak)->count(),
            'belum' => $details->where('work_status', ServiceWorkStatus::Belum)->count(),
            'total' => $details->count(),
        ];
    }

    /**
     * Grup tanpa nama atau grup satu baris (mis. Analisa Lab) tampil sebagai satu baris pekerjaan tanpa huruf,
     * sama dengan Laporan Pemeliharaan.
     *
     * @param  Collection<int, TransServiceDailyDt>  $rows
     * @return list<array<string, mixed>>
     */
    private function groups(Collection $rows): array
    {
        $letters = range('a', 'z');
        $number = 0;

        return $rows
            ->groupBy(fn (TransServiceDailyDt $detail): string => $detail->group_sequence.'|'.$detail->group_name)
            ->map(function (Collection $groupRows) use ($letters, &$number): array {
                $first = $groupRows->first();
                $isFlat = $first->is_single_row || $first->group_name === null;
                $number++;

                return [
                    'number' => $first->group_name === null ? null : $number,
                    'name' => $isFlat ? null : $first->group_name,
                    'rows' => $groupRows->values()->map(fn (TransServiceDailyDt $detail, int $index): array => [
                        'letter' => $isFlat ? null : ($letters[$index] ?? '-'),
                        'task' => (string) $detail->task_name,
                        'condition' => $detail->condition?->value,
                        'conditionLabel' => $detail->condition?->label(),
                        'workStatus' => $detail->work_status?->value,
                        'workStatusLabel' => $detail->work_status?->label(),
                        'remarks' => $detail->remarks,
                    ])->all(),
                ];
            })
            ->values()
            ->all();
    }
}
