<?php

namespace App\Services\Project;

use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Support\Features;
use Illuminate\Validation\ValidationException;

/**
 * Paket B (pertanyaan terbuka no. 4): periode project tidak boleh diubah sehingga tahap
 * planning yang sudah bertanggal (Draft maupun Final) berada di luar periode.
 */
class CheckPlanningPeriodService
{
    public function execute(TransProjectHd $project, string $startDate, string $endDate): void
    {
        if (! Features::constructionPlanning() || ! $project->isConstruction()) {
            return;
        }

        $planning = $project->planning()->first();
        if ($planning === null) {
            return;
        }

        $start = date('Y-m-d', strtotime($startDate));
        $end = date('Y-m-d', strtotime($endDate));

        foreach ($planning->stages()->get()->values() as $index => $stage) {
            /** @var TransProjectPlanningDt $stage */
            foreach ([$stage->start_date, $stage->end_date] as $date) {
                if ($date !== null && ($date->toDateString() < $start || $date->toDateString() > $end)) {
                    throw ValidationException::withMessages([
                        'data.start_date' => sprintf('Periode baru membuat tahap planning ke-%d (%s) berada di luar periode project.', $index + 1, $stage->work_name),
                    ]);
                }
            }
        }
    }
}
