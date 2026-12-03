<?php

namespace App\Services\Shared;

use App\Models\TransSalesOrderHd;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Tanggal transaksi dokumen turunan tidak boleh lebih awal dari tanggal dokumen sumbernya:
 * Quotation → Sales Order → Project → Invoice → Payment, serta Project → BAST dan Project → Kontrak Layanan.
 *
 * Arah sebaliknya (tanggal sumber diubah setelah turunannya ada) tidak perlu dicek: Quotation hanya bisa
 * diubah saat Draft, tanggal Sales Order dan Project tidak bisa diubah, dan Invoice terkunci setelah ada pembayaran.
 */
final class TransactionDateRule
{
    /**
     * Sumber tanggal Invoice: Project bila Sales Order sudah punya project, selain itu Sales Order.
     *
     * @return array{date: CarbonInterface|null, label: string}
     */
    public static function invoiceSource(TransSalesOrderHd $order): array
    {
        $projectDate = $order->project?->transaction_date;

        return $projectDate !== null
            ? ['date' => $projectDate, 'label' => 'Project']
            : ['date' => $order->transaction_date, 'label' => 'Sales Order'];
    }

    /**
     * @throws ValidationException bila $date lebih awal dari $sourceDate.
     */
    public static function ensureNotBefore(
        CarbonInterface|string $date,
        ?CarbonInterface $sourceDate,
        string $document,
        string $source,
        string $field = 'transaction_date',
    ): void {
        if ($sourceDate === null) {
            return;
        }

        if (CarbonImmutable::parse($date)->startOfDay()->lt(CarbonImmutable::instance($sourceDate)->startOfDay())) {
            throw ValidationException::withMessages([$field => self::message($document, $source, $sourceDate)]);
        }
    }

    public static function message(string $document, string $source, CarbonInterface $sourceDate): string
    {
        return "Tanggal {$document} tidak boleh sebelum tanggal {$source} ({$sourceDate->translatedFormat('d M Y')}).";
    }
}
