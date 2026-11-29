<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Poin teks (`work_detail`) tahap Konstruksi menjadi sub-pekerjaan (keputusan K8).
 *
 * Dikonversi: master tahap tipe Konstruksi dan planning Draft project Konstruksi. Tidak disentuh:
 * Konsultan, planning Final (baseline), dan tahap pelaksanaan. Tahap dengan satu poin saja dibiarkan
 * sebagai poin teks (satu sub-pekerjaan sama dengan tahapnya sendiri). Idempoten: tahap yang sudah
 * punya sub-pekerjaan dilewati.
 */
return new class extends Migration
{
    private const MIN_POINTS_TO_CONVERT = 2;

    /** Sama dengan WorkflowsRelationManager: baris terhapus disimpan di 1.000.000 + id. */
    private const DELETED_SEQUENCE_OFFSET = 1_000_000;

    public function up(): void
    {
        DB::transaction(function (): void {
            $constructionTypeIds = DB::table('ms_project_type')->where('category', 'konstruksi')->pluck('id');

            foreach ($constructionTypeIds as $typeId) {
                $this->convertOwner('ms_project_workflow', 'type_id', $typeId, 'name', withDates: false);
            }

            $draftPlanningIds = DB::table('trans_project_planning_hd as planning')
                ->join('ms_status as status', 'status.id', '=', 'planning.status_id')
                ->join('trans_project_hd as project', 'project.id', '=', 'planning.project_hd_id')
                ->join('ms_project_type as type', 'type.id', '=', 'project.project_type_id')
                ->where('status.code', 'draft')
                ->where('type.category', 'konstruksi')
                ->whereNull('planning.deleted_at')
                ->pluck('planning.id');

            foreach ($draftPlanningIds as $planningId) {
                $this->convertOwner('trans_project_planning_dt', 'planning_hd_id', $planningId, 'work_name', withDates: true);
            }
        });
    }

    /**
     * Data hasil konversi tidak dikembalikan: sub-pekerjaan bisa sudah diubah atau dicentang.
     */
    public function down(): void {}

    private function convertOwner(string $table, string $ownerColumn, int $ownerId, string $nameColumn, bool $withDates): void
    {
        $active = DB::table($table)->where($ownerColumn, $ownerId)->whereNull('deleted_at')->orderBy('sequence')->get();
        $parentIdsWithChildren = $active->whereNotNull('parent_id')->pluck('parent_id')->unique();
        $temporarySequence = (int) DB::table($table)->where($ownerColumn, $ownerId)->max('sequence') + 1;
        $converted = false;

        foreach ($active->whereNull('parent_id') as $stage) {
            $points = collect(json_decode($stage->work_detail ?? '[]', true) ?: [])
                ->map(fn (mixed $point): string => trim((string) $point))
                ->filter()
                ->values();

            if ($parentIdsWithChildren->contains($stage->id) || $points->count() < self::MIN_POINTS_TO_CONVERT) {
                continue;
            }

            foreach ($points as $point) {
                $child = [
                    $ownerColumn => $ownerId,
                    'parent_id' => $stage->id,
                    'sequence' => $temporarySequence++,
                    $nameColumn => mb_substr($point, 0, 128),
                    'work_detail' => json_encode([]),
                    'progress_weight' => 0,
                    'created_by' => $stage->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if ($table === 'ms_project_workflow') {
                    $child['active'] = $stage->active;
                } else {
                    $child['project_workflow_id'] = null;
                }

                if ($withDates) {
                    $child['start_date'] = $stage->start_date;
                    $child['end_date'] = $stage->end_date;
                }

                DB::table($table)->insert($child);
            }

            DB::table($table)->where('id', $stage->id)->update(['work_detail' => json_encode([]), 'updated_at' => now()]);
            $converted = true;
        }

        if ($converted) {
            $this->resequence($table, $ownerColumn, $ownerId);
        }
    }

    /**
     * Urutan datar: setiap sub-pekerjaan tepat di bawah tahapnya. Unique (pemilik, sequence) juga mengenai
     * baris soft delete, jadi baris terhapus dipindah ke 1.000.000 + id dan baris aktif lewat angka sementara.
     */
    private function resequence(string $table, string $ownerColumn, int $ownerId): void
    {
        $all = DB::table($table)->where($ownerColumn, $ownerId)->orderBy('sequence')->get(['id', 'parent_id', 'sequence', 'deleted_at']);
        $active = $all->whereNull('deleted_at')->values();
        $activeIds = $active->pluck('id');

        $isChild = fn (object $row): bool => $row->parent_id !== null && $activeIds->contains($row->parent_id);

        /** @var Collection<int, int> $ordered */
        $ordered = collect();
        foreach ($active->reject($isChild) as $root) {
            $ordered->push($root->id);
            foreach ($active->filter(fn (object $row): bool => $isChild($row) && $row->parent_id === $root->id) as $child) {
                $ordered->push($child->id);
            }
        }

        foreach ($all->whereNotNull('deleted_at') as $row) {
            DB::table($table)->where('id', $row->id)->update(['sequence' => self::DELETED_SEQUENCE_OFFSET + $row->id]);
        }

        $temporary = self::DELETED_SEQUENCE_OFFSET / 2;
        foreach ($active as $row) {
            DB::table($table)->where('id', $row->id)->update(['sequence' => ++$temporary]);
        }

        foreach ($ordered as $index => $id) {
            DB::table($table)->where('id', $id)->update(['sequence' => $index + 1]);
        }
    }
};
