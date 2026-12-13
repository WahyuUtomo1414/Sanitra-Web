<?php

namespace App\Services\Bast;

use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Shared\PdfDocumentDataService;
use DomainException;

class BastPdfDataService
{
    public function __construct(private PdfDocumentDataService $document) {}

    /** @return array<string, mixed> */
    public function execute(TransBast $bast): array
    {
        $bast->load(['reference.company.picEmployee', 'client', 'handoverBy', 'stage', 'status', 'items']);
        BastDocument::ensureComplete($bast, 'PDF hanya dapat dicetak setelah semua butir wajib terisi.');
        $project = $bast->reference;

        if (! $project instanceof TransProjectHd) {
            throw new DomainException('Project rujukan BAST tidak tersedia.');
        }

        $date = $bast->transaction_date->locale('id');
        $period = collect([$bast->period_start, $bast->period_end])->filter()
            ->map(fn ($day): string => $day->locale('id')->translatedFormat('d F Y'))
            ->implode(' s.d. ');

        return [
            ...$this->document->company($project->company),
            'bast' => $bast,
            'project' => $project,
            'dayName' => $date->translatedFormat('l'),
            'dateText' => $date->translatedFormat('d F Y'),
            'period' => $period !== '' ? $period : '-',
            'title' => $bast->document_title ?: 'Berita Acara Serah Terima Pekerjaan',
        ];
    }
}
