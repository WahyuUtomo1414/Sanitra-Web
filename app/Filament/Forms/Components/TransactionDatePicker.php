<?php

namespace App\Filament\Forms\Components;

use App\Services\Shared\TransactionDateRule;
use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\DatePicker;

/**
 * DatePicker tanggal transaksi yang dibatasi tanggal dokumen sumbernya (lihat TransactionDateRule).
 *
 * Tanggal sebelum sumber tidak bisa dipilih di kalender, dan validasi form menolaknya dengan pesan
 * yang menyebut dokumen sumber. Service tetap memvalidasi ulang, karena batas di form bisa dilewati.
 */
class TransactionDatePicker extends DatePicker
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false);
    }

    /**
     * @param  Closure(): (array{date: CarbonInterface|null, label: string}|null)  $source  dievaluasi dengan injeksi Filament (Get, $record, ...).
     */
    public function notBeforeSource(Closure $source, string $document): static
    {
        $resolve = fn (): ?array => $this->evaluate($source);

        return $this
            ->minDate(fn (): ?string => ($resolve()['date'] ?? null)?->toDateString())
            ->validationMessages([
                'after_or_equal' => function () use ($resolve, $document): ?string {
                    $resolved = $resolve();

                    return isset($resolved['date'])
                        ? TransactionDateRule::message($document, $resolved['label'], $resolved['date'])
                        : null;
                },
            ]);
    }
}
