<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Membaca lembar pertama file import planning apa adanya (baris judul ikut). Validasi di ImportProjectPlanningService.
 */
class ProjectPlanningSheetImport implements ToArray, WithCalculatedFormulas
{
    /** @var list<list<mixed>> */
    public array $rows = [];

    /** @param  list<list<mixed>>  $array */
    public function array(array $array): void
    {
        $this->rows = $this->rows === [] ? $array : $this->rows;
    }
}
