<?php

namespace App\Filament\Client\Widgets;

use App\Filament\Resources\TransProjectHds\Widgets\ProjectSCurveChart;

/**
 * Kurva S di Portal Client: grafik yang sama dengan panel internal, tanpa dataset "Periode kendala"
 * (kendala adalah catatan internal, docs/task/portal-client/07-detail-konstruksi.md). `record` diisi halaman
 * ViewProject dengan project yang sudah lolos ClientPortalProjectScope.
 */
class ClientProjectSCurveChart extends ProjectSCurveChart
{
    protected function getData(): array
    {
        $data = parent::getData();
        $data['datasets'] = array_values(array_filter($data['datasets'], fn (array $dataset): bool => ($dataset['type'] ?? null) !== 'bar'));

        return $data;
    }
}
