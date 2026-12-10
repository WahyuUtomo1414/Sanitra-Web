<?php

namespace App\Providers;

use App\Models\MsClient;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\TransServiceDailyHd;
use App\Observers\MsCompanyObserver;
use App\Observers\MsEmployeeObserver;
use App\Observers\TransProjectDtObserver;
use App\Support\Testing\E2eClock;
use DateTimeInterface;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        E2eClock::register();

        // Lazy loading (N+1) hanya dicatat di log saat development lokal, tidak melempar error, supaya query
        // berulang cepat ketahuan. Staging, production, dan E2E tidak terpengaruh.
        Model::preventLazyLoading($this->app->isLocal());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            static $reported = [];
            $key = $model::class.'::'.$relation;
            if (! isset($reported[$key])) {
                $reported[$key] = true;
                Log::warning('Lazy loading: '.$key);
            }
        });

        // Tautan sementara file privat menaruh nama file di query (/berkas?path=...). CDN Hostinger mengubah alamat yang
        // berakhiran .png, .jpg, dan .jpeg, sehingga gambar lewat /storage/{path} bawaan Laravel menjadi 404.
        Storage::disk('local')->buildTemporaryUrlsUsing(
            fn (string $path, DateTimeInterface $expiration): string => URL::to(
                URL::temporarySignedRoute('private-file', $expiration, ['path' => $path], absolute: false),
            ),
        );

        MsCompany::observe(MsCompanyObserver::class);
        MsEmployee::observe(MsEmployeeObserver::class);
        TransProjectDt::observe(TransProjectDtObserver::class);

        // Tanggal di form ditampilkan "27 Nov 2026", sama dengan tampilan tabel dan detail, lewat date picker
        // Filament (bukan kalender bawaan browser yang tampilannya berbeda per browser dan per bahasa OS).
        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker->native(false)->defaultDateDisplayFormat('d M Y'));

        // Ajakan "Buat ... untuk memulai" di tabel kosong hanya muncul bila tombol buatnya benar-benar tampil
        // (bukan di halaman Lihat atau untuk role tanpa izin membuat).
        Table::configureUsing(fn (Table $table) => $table->emptyStateDescription(
            fn (Table $table): ?string => $table->getAction('create')?->isVisible()
                ? __('filament-tables::table.empty.description', ['model' => $table->getModelLabel()])
                : null,
        ));

        // Kolom TEXT MySQL maksimal 65.535 byte; tanpa batas, teks sangat panjang lolos validasi lalu gagal
        // di database (error 500). Field yang punya batas sendiri (mis. Alamat Klien 255) tetap memakai batasnya.
        Textarea::configureUsing(fn (Textarea $textarea) => $textarea->maxLength(5000));

        // Pesan tipe dan ukuran file memakai nama format yang dikenal pengguna ("PDF, JPG, atau PNG"),
        // bukan MIME type ("application/pdf, image/jpeg, image/png") dan kilobyte.
        FileUpload::configureUsing(fn (FileUpload $upload) => $upload->validationMessages([
            'mimetypes' => fn (FileUpload $component): string => sprintf(
                '%s harus berformat %s.',
                ucfirst($component->getValidationAttribute()),
                self::fileTypeNames($component->getAcceptedFileTypes() ?? []),
            ),
            'max' => fn (FileUpload $component): string => sprintf(
                'Ukuran %s maksimal %s MB.',
                $component->getValidationAttribute(),
                rtrim(rtrim(number_format(((int) $component->getMaxSize()) / 1024, 1, ',', '.'), '0'), ','),
            ),
        ]));

        // Konfirmasi hapus menyebut data yang akan dihapus, bukan sekadar "Apakah Anda yakin...".
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->modalDescription(
            fn (DeleteAction $action): string => sprintf('Yakin ingin menghapus "%s"?', self::recordIdentity($action->getRecord(), $action->getRecordTitle())),
        ));
        ForceDeleteAction::configureUsing(fn (ForceDeleteAction $action) => $action->modalDescription(
            fn (ForceDeleteAction $action): string => sprintf('"%s" akan dihapus permanen dan tidak bisa dikembalikan.', self::recordIdentity($action->getRecord(), $action->getRecordTitle())),
        ));

        Relation::morphMap([
            'client' => MsClient::class,
            'employee' => MsEmployee::class,
            'project' => TransProjectHd::class,
            'project_issue' => TransProjectIssue::class,
            'service_daily' => TransServiceDailyHd::class,
        ]);
    }

    /** Kode dan nama record (mis. "CLI0009 — PT Contoh"), atau judul record Filament bila keduanya kosong. */
    /**
     * Nama format file untuk pesan validasi, mis. "PDF, JPG, atau PNG".
     *
     * @param  array<int, string>  $mimeTypes
     */
    private static function fileTypeNames(array $mimeTypes): string
    {
        $names = collect($mimeTypes)->map(fn (string $mimeType): string => match ($mimeType) {
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPG',
            'image/png' => 'PNG',
            'image/*' => 'gambar (JPG, PNG, atau WebP)',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'Excel .xlsx',
            default => strtoupper(str($mimeType)->afterLast('/')->toString()),
        })->unique()->values();

        return match (true) {
            $names->count() > 2 => $names->slice(0, -1)->implode(', ').', atau '.$names->last(),
            $names->count() === 2 => $names->implode(' atau '),
            default => (string) $names->first(),
        };
    }

    private static function recordIdentity(?Model $record, string $fallback): string
    {
        $identity = collect([$record?->getAttribute('code'), $record?->getAttribute('name')])
            ->filter(fn (mixed $value): bool => is_string($value) && filled($value))
            ->implode(' — ');

        return $identity !== '' ? $identity : $fallback;
    }
}
