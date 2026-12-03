<?php

namespace App\Filament\Pages;

use App\Enums\ServiceChecklistSection;
use App\Enums\ServiceCondition;
use App\Enums\ServiceWorkStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Filament\Resources\TransServiceDailyHds\TransServiceDailyHdResource;
use App\Models\MsEmployee;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyDt;
use App\Models\TransServiceDailyHd;
use App\Services\ServiceContract\DailyReportGuard;
use App\Services\ServiceContract\SaveDailyReportService;
use App\Services\ServiceContract\StartDailyReportService;
use App\Services\ServiceContract\SubmitDailyReportService;
use BackedEnum;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

/**
 * Halaman Isi LKH untuk operator lapangan (mobile-first). Semua aturan ada di service ServiceContract.
 */
class ServiceDailyReportPage extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static string|UnitEnum|null $navigationGroup = 'Project';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Isi LKH';

    protected static ?string $title = 'Isi Lembar Kerja Harian';

    protected static ?string $slug = 'lkh';

    protected string $view = 'filament.pages.service-daily-report';

    #[Url(as: 'report')]
    public ?int $reportId = null;

    public ?int $contractId = null;

    public string $reportDate = '';

    public string $notes = '';

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public ?string $savedAt = null;

    public static function canAccess(): bool
    {
        return Gate::allows('Fill:TransServiceDailyHd');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->reportDate = today()->toDateString();

        if ($this->reportId !== null) {
            $this->loadReport();

            return;
        }

        $contracts = $this->contractOptions();
        if (count($contracts) === 1) {
            $this->contractId = (int) array_key_first($contracts);
        }
    }

    public function getTitle(): string
    {
        return 'Isi LKH';
    }

    /** @return array<int, string> */
    public function contractOptions(): array
    {
        $employee = $this->employee();
        if ($employee === null) {
            return [];
        }

        return TransServiceContract::query()
            ->whereHas('status', fn (Builder $query) => $query->where('type', ServiceContractStatus::type()->value)->where('code', ServiceContractStatus::Active->value))
            ->whereHas('operators', fn (Builder $query) => $query->where('employee_id', $employee->id)
                ->where(fn (Builder $active) => $active->whereNull('end_date')->orWhereDate('end_date', '>=', today())))
            ->with('project.client')
            ->get()
            ->mapWithKeys(fn (TransServiceContract $contract): array => [$contract->id => $contract->location.' — '.$contract->project?->client?->name])
            ->all();
    }

    public function start(): void
    {
        $employee = $this->employee();

        if ($employee === null) {
            $this->fail('Akun Anda belum terhubung ke data karyawan, sehingga tidak dapat mengisi LKH.');

            return;
        }

        $contract = TransServiceContract::query()->find($this->contractId);
        if ($contract === null) {
            $this->fail('Pilih kontrak terlebih dahulu.');

            return;
        }

        try {
            $report = app(StartDailyReportService::class)->execute($contract, $this->reportDate, $employee);
        } catch (DomainException|ValidationException $exception) {
            $this->fail($this->message($exception));

            return;
        }

        $this->reportId = $report->id;
        $this->loadReport();
    }

    public function setCondition(int $index, string $value): void
    {
        if (! isset($this->rows[$index]) || ServiceCondition::tryFrom($value) === null) {
            return;
        }

        $this->rows[$index]['condition'] = $value;
        $this->persist();
    }

    public function setWorkStatus(int $index, string $value): void
    {
        if (! isset($this->rows[$index]) || ServiceWorkStatus::tryFrom($value) === null) {
            return;
        }

        $this->rows[$index]['work_status'] = $value;
        $this->persist();
    }

    /** Isi semua baris kosong (atau baris satu grup) dengan Normal dan Sudah dikerjakan. */
    public function fillAllNormal(?string $groupKey = null): void
    {
        foreach ($this->rows as $index => $row) {
            if ($groupKey !== null && $row['group_key'] !== $groupKey) {
                continue;
            }

            $this->rows[$index]['condition'] ??= ServiceCondition::Normal->value;
            $this->rows[$index]['work_status'] ??= ServiceWorkStatus::Sudah->value;
        }

        $this->persist();
    }

    public function addExtra(): void
    {
        $this->rows[] = [
            'id' => null,
            'group_key' => 'D',
            'section' => ServiceChecklistSection::D->value,
            'group_name' => null,
            'is_single_row' => false,
            'task_name' => '',
            'hint' => null,
            'condition' => null,
            'work_status' => null,
            'remarks' => null,
        ];
    }

    public function removeExtra(int $index): void
    {
        if (($this->rows[$index]['section'] ?? null) !== ServiceChecklistSection::D->value) {
            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->persist();
    }

    /** Simpan otomatis saat keterangan, catatan, atau nama pekerjaan lain diketik. */
    public function updated(string $property): void
    {
        if (Str::startsWith($property, ['rows.', 'notes'])) {
            $this->persist();
        }
    }

    public function updatedPhoto(): void
    {
        $report = $this->report();
        if ($report === null || $this->photo === null) {
            return;
        }

        try {
            $this->validate(['photo' => ['image', 'max:10240']], [
                'photo.image' => 'Foto harus berupa gambar (JPG, PNG, atau format foto lain).',
                'photo.max' => 'Ukuran foto maksimal 10 MB.',
            ]);
        } catch (ValidationException $exception) {
            $this->photo = null;
            $this->fail($this->message($exception));

            return;
        }

        try {
            SaveDailyReportService::ensureEditable($report->loadMissing(['contract', 'period']));
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());

            return;
        }

        $path = $this->photo->store('documents/service-daily/'.$report->id, 'local');
        $report->documents()->create([
            'name' => Str::limit($this->photo->getClientOriginalName(), 128, ''),
            'file_path' => $path,
        ]);
        $this->photo = null;

        Notification::make()->title('Foto ditambahkan.')->success()->send();
    }

    public function submit(): void
    {
        $report = $this->report();
        if ($report === null) {
            return;
        }

        if ($this->unnamedExtraCount() > 0) {
            $this->fail('Nama pekerjaan lain wajib diisi. Hapus barisnya bila tidak dipakai.');

            return;
        }

        if (! $this->persist()) {
            return;
        }

        try {
            app(SubmitDailyReportService::class)->execute($report);
        } catch (DomainException|ValidationException $exception) {
            $this->fail($this->message($exception));

            return;
        }

        Notification::make()->title('LKH dikirim ke Supervisor.')->success()->send();
        $this->loadReport();
    }

    public function report(): ?TransServiceDailyHd
    {
        return $this->reportId ? TransServiceDailyHd::query()->with(['contract.project.client', 'status', 'period', 'documents'])->find($this->reportId) : null;
    }

    public function isEditable(): bool
    {
        return (bool) $this->report()?->statusEnum()?->isEditable();
    }

    /** Baris belum lengkap: kondisi/status kosong, atau pekerjaan Lain-lain tanpa nama (baris itu tidak disimpan). */
    public function emptyCount(): int
    {
        return collect($this->rows)->filter(fn (array $row): bool => $row['condition'] === null
            || $row['work_status'] === null
            || ($row['section'] === ServiceChecklistSection::D->value && blank($row['task_name'])))->count();
    }

    private function unnamedExtraCount(): int
    {
        return collect($this->rows)->filter(fn (array $row): bool => $row['section'] === ServiceChecklistSection::D->value && blank($row['task_name']))->count();
    }

    /** Pesan penangguhan untuk kontrak yang dipilih, agar operator tahu sebelum menekan Isi LKH. */
    public function selectedContractBlockedMessage(): ?string
    {
        $contract = $this->contractId ? TransServiceContract::query()->find($this->contractId) : null;
        if ($contract === null) {
            return null;
        }

        try {
            DailyReportGuard::ensureServiceRunning($contract);
        } catch (DomainException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    /** @return array<string, array{label: string, rows: array<int, array<string, mixed>>}> */
    public function groupedRows(): array
    {
        $groups = [];

        foreach ($this->rows as $index => $row) {
            $key = $row['group_key'];
            $groups[$key] ??= [
                'label' => $row['section'] === ServiceChecklistSection::D->value
                    ? 'D. '.ServiceChecklistSection::D->label()
                    : $row['section'].'. '.($row['group_name'] ?? ''),
                'rows' => [],
            ];
            $groups[$key]['rows'][$index] = $row;
        }

        return $groups;
    }

    public function historyUrl(): string
    {
        return TransServiceDailyHdResource::getUrl('index');
    }

    private function persist(): bool
    {
        $report = $this->report();
        if ($report === null || ! $report->statusEnum()?->isEditable()) {
            return false;
        }

        try {
            app(SaveDailyReportService::class)->execute($report, [
                'notes' => $this->notes,
                'rows' => collect($this->rows)->map(fn (array $row): array => Arr::only($row, ['id', 'task_name', 'condition', 'work_status', 'remarks']))->all(),
            ]);
        } catch (DomainException|ValidationException $exception) {
            $this->fail($this->message($exception));

            return false;
        }

        $this->syncExtraIds($report);
        $this->savedAt = now()->format('H:i');

        return true;
    }

    /** Baris Lain-lain baru mendapat id setelah disimpan. */
    private function syncExtraIds(TransServiceDailyHd $report): void
    {
        $extraIds = $report->details()->where('section', ServiceChecklistSection::D->value)->orderBy('sequence')->pluck('id')->all();
        $position = 0;

        foreach ($this->rows as $index => $row) {
            if ($row['section'] !== ServiceChecklistSection::D->value || blank($row['task_name'])) {
                continue;
            }

            $this->rows[$index]['id'] = $extraIds[$position++] ?? $row['id'];
        }
    }

    private function loadReport(): void
    {
        $report = $this->report();
        abort_if($report === null, 404);

        if (! DailyReportGuard::isSuperAdmin(auth()->user()) && (int) auth()->user()?->employee_id !== (int) $report->operator_employee_id) {
            abort(403);
        }

        $this->contractId = $report->contract_id;
        $this->reportDate = $report->report_date->toDateString();
        $this->notes = (string) $report->notes;
        $this->rows = $report->details()->with('checklistItem')->get()
            ->map(fn (TransServiceDailyDt $detail): array => [
                'id' => $detail->id,
                'group_key' => $detail->section === ServiceChecklistSection::D ? 'D' : $detail->section->value.'-'.$detail->group_sequence,
                'section' => $detail->section->value,
                'group_name' => $detail->group_name,
                'is_single_row' => $detail->is_single_row,
                'task_name' => $detail->task_name,
                'hint' => $detail->checklistItem?->notes,
                'condition' => $detail->condition?->value,
                'work_status' => $detail->work_status?->value,
                'remarks' => $detail->remarks,
            ])->values()->all();
    }

    private function employee(): ?MsEmployee
    {
        return auth()->user()?->employee;
    }

    private function fail(string $message): void
    {
        Notification::make()->title($message)->danger()->send();
    }

    private function message(DomainException|ValidationException $exception): string
    {
        return $exception instanceof ValidationException
            ? (string) Arr::first(Arr::flatten($exception->errors()))
            : $exception->getMessage();
    }

    public function statusLabel(): string
    {
        return $this->report()?->statusEnum()?->label() ?? ServiceDailyStatus::Draft->label();
    }
}
