<?php

namespace App\Support\Testing;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;

/**
 * Jam palsu untuk E2E real case (tests/e2e/flows/real-case): project dijalankan berbulan-bulan dalam beberapa menit.
 *
 * Hanya aktif bila APP_ENV=testing DAN SANITRA_E2E_CLOCK_FILE diisi (tests/e2e/start-server.sh). Di lingkungan lain
 * jam tidak berubah dan route `__e2e/*` tidak terdaftar.
 */
final class E2eClock
{
    /** Perintah harian yang di server dijalankan cron (routes/console.php). */
    private const DAILY_COMMANDS = ['service:activate-periods', 'service:renewal-reminders', 'invoice:due-reminders'];

    public static function register(): void
    {
        $file = config('sanitra.e2e_clock_file');

        if (! app()->environment('testing') || blank($file)) {
            return;
        }

        if (is_file($file) && filled($now = trim((string) file_get_contents($file)))) {
            Carbon::setTestNow(CarbonImmutable::parse($now, config('app.timezone')));
            // Pembersihan unggahan sementara membandingkan jam palsu dengan waktu file asli, sehingga file yang
            // baru diunggah dianggap kedaluwarsa dan terhapus.
            config(['livewire.temporary_file_upload.cleanup' => false]);
        }

        Route::post('__e2e/clock', function (Request $request) use ($file): JsonResponse {
            $data = $request->validate(['now' => ['nullable', 'date']]);
            file_put_contents($file, $data['now'] ?? '');

            return response()->json(['now' => $data['now'] ?? null]);
        });

        Route::post('__e2e/run-daily', function (): JsonResponse {
            $output = [];
            foreach (self::DAILY_COMMANDS as $command) {
                // Proses konsol tersendiri seperti cron di server: tanpa login dan dengan jam palsu yang sama.
                $output[$command] = trim(Process::path(base_path())->run([PHP_BINARY, 'artisan', $command, '--no-ansi'])->throw()->output());
            }

            return response()->json($output);
        });
    }
}
