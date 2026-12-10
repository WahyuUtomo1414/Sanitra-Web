<?php

namespace App\Exports;

use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Unduh planning dalam format template import (06 §6.3). Lembar pertama berisi data dan dibaca saat import; lembar
 * "Cara Isi" hanya petunjuk. No `1` = tahap, `1.1` = sub-pekerjaan; Bobot hanya di tahap; poin dipisah " | ".
 */
class ProjectPlanningExport implements FromArray, WithColumnWidths, WithEvents, WithHeadings, WithTitle
{
    public const HEADINGS = ['No', 'Nama', 'Bobot', 'Mulai', 'Selesai', 'Poin Pekerjaan', 'Catatan'];

    public const POINT_SEPARATOR = ' | ';

    /** Format dan validasi juga dipasang di baris kosong, untuk tahap yang ditambahkan pengguna. */
    private const FORMATTED_ROW_LIMIT = 200;

    private const DATE_FORMAT = 'dd mmm yyyy';

    private const GREEN = 'FF166534';

    private const LIGHT_GREEN = 'FFDCFCE7';

    private const GRAY = 'FFE4E4E7';

    public function __construct(private TransProjectPlanningHd $planning) {}

    public function title(): string
    {
        return 'Planning';
    }

    /** @return list<list<string|int|float|null>> */
    public function array(): array
    {
        $stages = $this->planning->stages()->get();
        $numbers = TransProjectPlanningDt::displayNumbers($stages);

        return $stages->map(fn (TransProjectPlanningDt $stage): array => [
            $numbers[$stage->id] ?? (string) $stage->sequence,
            $stage->work_name,
            $stage->parent_id === null ? $stage->progress_weight : null,
            $stage->start_date !== null ? ExcelDate::PHPToExcel($stage->start_date->toDateString()) : null,
            $stage->end_date !== null ? ExcelDate::PHPToExcel($stage->end_date->toDateString()) : null,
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
        return ['A' => 8, 'B' => 42, 'C' => 9, 'D' => 15, 'E' => 15, 'F' => 50, 'G' => 36, 'H' => 3, 'I' => 46];
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $this->writeNumbersAsText($sheet);
                $this->formatTable($sheet);
                $this->colorRows($sheet);
                $this->addValidation($sheet);
                $this->addGuideSheet($sheet);
            },
        ];
    }

    /** Sebagai angka, No "7.10" terbaca 7.1 sehingga import menganggap nomornya tidak urut. */
    private function writeNumbersAsText(Worksheet $sheet): void
    {
        $sheet->getStyle('A2:A'.self::FORMATTED_ROW_LIMIT)->getNumberFormat()->setFormatCode('@');
        $stages = $this->planning->stages()->get();
        $numbers = TransProjectPlanningDt::displayNumbers($stages);

        foreach ($stages->values() as $index => $stage) {
            $cell = $sheet->getCell('A'.($index + 2));
            $cell->setValueExplicit($numbers[$stage->id] ?? (string) $stage->sequence, DataType::TYPE_STRING);
            $cell->getIgnoredErrors()->setNumberStoredAsText(true);

        }
    }

    /** Tahap hijau dan tebal, sub-pekerjaan menjorok, dan sel yang dihitung otomatis abu-abu. */
    private function colorRows(Worksheet $sheet): void
    {
        $stages = $this->planning->stages()->get();
        $parentIds = $stages->pluck('parent_id')->filter()->flip();

        foreach ($stages->values() as $index => $stage) {
            $row = $index + 2;

            if ($stage->parent_id !== null) {
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(2);
                $this->fill($sheet, "C{$row}", self::GRAY);

                continue;
            }

            $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
            $this->fill($sheet, "A{$row}:G{$row}", self::LIGHT_GREEN);
            if ($parentIds->has($stage->id)) {
                $this->fill($sheet, "D{$row}:E{$row}", self::GRAY);
            }
        }
    }

    private function fill(Worksheet $sheet, string $range, string $color): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($color);
    }

    private function formatTable(Worksheet $sheet): void
    {
        $last = self::FORMATTED_ROW_LIMIT;

        $sheet->freezePane('C2');
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GREEN]],
        ]);
        $sheet->getStyle('A1:G'.max(2, $sheet->getHighestDataRow()))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::GRAY);
        $sheet->getStyle("D2:E{$last}")->getNumberFormat()->setFormatCode(self::DATE_FORMAT);
        $sheet->getStyle("C1:E{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F2:G{$last}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("A2:G{$last}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        // Keterangan di baris judul, di luar kolom yang dibaca import.
        $sheet->setCellValueExplicit('I1', sprintf('Periode project: %s', $this->period()), DataType::TYPE_STRING);
        $sheet->getStyle('I1')->getFont()->setBold(true);

        // Baris yang ditambahkan pengguna di bawah data diwarnai mengikuti kolom No.
        $first = $this->planning->stages()->count() + 2;
        $sheet->setConditionalStyles("A{$first}:G{$last}", [$this->fillWhen(sprintf('AND($A%1$d<>"",ISERROR(FIND(".",$A%1$d)))', $first), self::LIGHT_GREEN)]);
    }

    private function fillWhen(string $formula, string $color): Conditional
    {
        $conditional = new Conditional;
        $conditional->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition($formula)->setStopIfTrue(true);
        $conditional->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setARGB($color);

        return $conditional;
    }

    private function addValidation(Worksheet $sheet): void
    {
        $project = $this->planning->project;

        $date = (new DataValidation)
            ->setType(DataValidation::TYPE_DATE)
            ->setOperator(DataValidation::OPERATOR_BETWEEN)
            ->setFormula1((string) ExcelDate::PHPToExcel($project->start_date->toDateString()))
            ->setFormula2((string) ExcelDate::PHPToExcel($project->end_date->toDateString()))
            ->setAllowBlank(true)
            ->setShowInputMessage(true)->setPromptTitle('Isi tanggal')
            ->setPrompt("Contoh: 05/12/2026.\nPeriode project: {$this->period()}.\nSel abu-abu dihitung otomatis.")
            ->setShowErrorMessage(true)->setErrorTitle('Tanggal tidak sesuai')
            ->setError("Isi tanggal di dalam periode project: {$this->period()}.");
        $sheet->setDataValidation('D2:E'.self::FORMATTED_ROW_LIMIT, $date);

        $weight = (new DataValidation)
            ->setType(DataValidation::TYPE_WHOLE)
            ->setOperator(DataValidation::OPERATOR_BETWEEN)
            ->setFormula1('1')->setFormula2('100')
            ->setAllowBlank(true)
            ->setShowErrorMessage(true)->setErrorTitle('Bobot tidak sesuai')
            ->setError('Bobot tahap berupa bilangan bulat 1 sampai 100. Total semua tahap 100.');
        $sheet->setDataValidation('C2:C'.self::FORMATTED_ROW_LIMIT, $weight);
    }

    private function addGuideSheet(Worksheet $planningSheet): void
    {
        $workbook = $planningSheet->getParentOrThrow();
        $guide = $workbook->createSheet();
        $guide->setTitle('Cara Isi');

        $rows = [
            ['Cara mengisi planning', null],
            ['Periode project', $this->period()],
            [null, null],
            ['Kolom', 'Cara mengisi'],
            ['No', 'Baris hijau bernomor 1, 2, 3 adalah tahap. Nomor 1.1, 1.2 adalah sub-pekerjaan dari tahap 1. Nomor harus urut.'],
            ['Nama', 'Nama tahap atau sub-pekerjaan. Wajib diisi.'],
            ['Bobot', 'Hanya untuk tahap, dalam persen. Total semua tahap harus 100. Bobot sub-pekerjaan dibagi rata otomatis.'],
            ['Mulai, Selesai', 'Ketik tanggal, contoh 05/12/2026. Harus di dalam periode project. Pastikan bulan yang tampil di sel sudah benar.'],
            ['Sel abu-abu', 'Tidak perlu diisi. Tanggal tahap yang punya sub-pekerjaan mengikuti sub-pekerjaannya, dan bobot sub-pekerjaan dibagi rata otomatis.'],
            ['Poin Pekerjaan', 'Boleh kosong. Rincian kecil di dalam pekerjaan. Bila lebih dari satu, pisahkan dengan tanda |, contoh: Ukur lokasi | Pasang patok'],
            ['Catatan', 'Boleh kosong.'],
            [null, null],
            ['Menambah pekerjaan', 'Sisipkan baris baru di lembar Planning, lalu sesuaikan nomornya supaya tetap urut.'],
            ['Setelah selesai', 'Simpan sebagai .xlsx, lalu buka halaman Planning > Excel & Salin > Import Excel. Isi planning Draft diganti dengan isi file ini.'],
        ];

        foreach ($rows as $index => [$label, $text]) {
            $guide->setCellValueExplicit('A'.($index + 1), (string) $label, DataType::TYPE_STRING);
            $guide->setCellValueExplicit('B'.($index + 1), (string) $text, DataType::TYPE_STRING);
        }

        $guide->getColumnDimension('A')->setWidth(22);
        $guide->getColumnDimension('B')->setWidth(90);
        $guide->getStyle('A1:B'.count($rows))->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $guide->getStyle('A1:A'.count($rows))->getFont()->setBold(true);
        $guide->getStyle('A1')->getAlignment()->setWrapText(false);
        $guide->getStyle('A1')->getFont()->setSize(14);
        $guide->getStyle('A4:B4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GREEN]],
        ]);

        $workbook->setActiveSheetIndex(0);
    }

    private function period(): string
    {
        $project = $this->planning->project;

        return $project->start_date->locale('id')->translatedFormat('d M Y').' – '.$project->end_date->locale('id')->translatedFormat('d M Y');
    }
}
