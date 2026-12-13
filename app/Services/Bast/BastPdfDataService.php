<?php

namespace App\Services\Bast;

use App\Models\MsBastTemplate;
use App\Models\MsBastTemplateDt;
use App\Models\TransBast;
use App\Models\TransBastDt;
use App\Models\TransProjectHd;
use App\Services\Shared\PdfDocumentDataService;
use DomainException;

/**
 * Data untuk view `pdf.bast` dalam dua bentuk:
 * - dokumen final (`execute`): jawaban tercetak, hanya bila semua butir wajib sudah terisi;
 * - form isian (`form`, `template`): kotak Ya/Tidak dan catatan dikosongkan untuk diisi tangan di lapangan.
 *   Foto tidak ikut dicetak di kedua bentuk.
 */
class BastPdfDataService
{
    public function __construct(private PdfDocumentDataService $document) {}

    /** @return array<string, mixed> */
    public function execute(TransBast $bast): array
    {
        $this->load($bast);
        BastDocument::ensureComplete($bast, 'PDF hanya dapat dicetak setelah semua butir wajib terisi.');

        return $this->build($bast, blank: false);
    }

    /**
     * Form isian manual dari BAST yang sudah dibuat: identitas BAST tercetak, jawaban dikosongkan.
     *
     * @return array<string, mixed>
     */
    public function form(TransBast $bast): array
    {
        $this->load($bast);

        if ($bast->items->isEmpty()) {
            throw new DomainException('BAST ini tidak memiliki butir pemeriksaan.');
        }

        return $this->build($bast, blank: true);
    }

    /**
     * Form isian kosong dari template: hanya judul dan butir yang tercetak, isian lain berupa garis titik.
     *
     * @return array<string, mixed>
     */
    public function template(MsBastTemplate $template): array
    {
        $template->load(['projectType.company.picEmployee', 'details' => fn ($query) => $query->where('active', true)->with('bastItem')]);

        if ($template->details->isEmpty()) {
            throw new DomainException('Template BAST belum memiliki butir.');
        }

        $bast = new TransBast(['document_title' => $template->document_title]);
        $bast->setRelation('items', $template->details->values()->map(fn (MsBastTemplateDt $detail, int $index): TransBastDt => new TransBastDt([
            'sequence' => $index + 1,
            'question' => $detail->bastItem->question,
            'is_required' => $detail->is_required,
        ])));

        return [
            ...$this->document->company($template->projectType?->company),
            'bast' => $bast,
            'blank' => true,
            'dayName' => null,
            'dateText' => null,
            'period' => null,
            'title' => $template->document_title,
        ];
    }

    private function load(TransBast $bast): void
    {
        $bast->load(['reference.company.picEmployee', 'client', 'handoverBy', 'stage', 'status', 'items']);
    }

    /** @return array<string, mixed> */
    private function build(TransBast $bast, bool $blank): array
    {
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
            'blank' => $blank,
            'dayName' => $date->translatedFormat('l'),
            'dateText' => $date->translatedFormat('d F Y'),
            'period' => $period !== '' ? $period : '-',
            'title' => $bast->document_title ?: 'Berita Acara Serah Terima Pekerjaan',
        ];
    }
}
