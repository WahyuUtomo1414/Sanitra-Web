<?php

namespace App\Filament\Resources\TransServiceContracts\Schemas;

use App\Enums\EmployeePosition;
use App\Enums\ProjectCategory;
use App\Enums\ServiceType;
use App\Enums\Status\ProjectStatus;
use App\Filament\Forms\Components\TransactionDatePicker;
use App\Models\MsEmployee;
use App\Models\TransProjectHd;
use App\Models\TransServiceContract;
use App\Services\Project\ProjectCompanyScope;
use App\Services\Quotation\TermScheduleRules;
use App\Services\ServiceContract\ServicePeriodPlanner;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class TransServiceContractForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kontrak')
                ->description('Data kontrak dan lokasi IPAL yang dilayani.')
                ->icon('heroicon-o-document-text')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Nomor Kontrak')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Dibuat otomatis saat disimpan'),
                    Select::make('project_hd_id')
                        ->label('Project')
                        ->options(fn (?TransServiceContract $record): array => self::projectOptions($record?->project_hd_id))
                        ->default(fn (): ?int => request()->integer('project') ?: null)
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => $set('duration_months',
                            self::orderTermCount(TransProjectHd::query()->find($get('project_hd_id'))) ?: TermScheduleRules::MIN_MONTHLY_TERMS))
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                    TransactionDatePicker::make('transaction_date')
                        ->label('Tanggal Kontrak')
                        ->default(today())
                        ->required()
                        ->live()
                        // Bulan mulai sebelum bulan tanggal kontrak ditolak service, jadi pilihan yang tidak lagi valid dikosongkan.
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            if (filled($get('start_date')) && ! array_key_exists($get('start_date'), self::startMonthOptions(null, $get('transaction_date')))) {
                                $set('start_date', null);
                            }
                        })
                        ->notBeforeSource(function (Get $get, ?TransServiceContract $record): ?array {
                            $project = $record?->project ?? TransProjectHd::query()->find($get('project_hd_id'));

                            return $project !== null ? ['date' => $project->transaction_date, 'label' => 'Project'] : null;
                        }, 'Kontrak'),
                    TextInput::make('location')
                        ->label('Lokasi IPAL')
                        ->placeholder('Mis. Gedung A, Jl. Contoh No. 1, Jakarta')
                        ->required()
                        ->maxLength(255),
                ]),

            Section::make('Jadwal Layanan')
                ->description('Jenis layanan, bulan mulai, dan lama kontrak. Satu bulan pelaksanaan = satu termin tagihan.')
                ->icon('heroicon-o-calendar-days')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Radio::make('service_type')
                        ->label('Jenis Layanan')
                        ->options(ServiceType::options())
                        ->descriptions(collect(ServiceType::cases())->mapWithKeys(fn (ServiceType $type): array => [$type->value => $type->description()])->all())
                        ->default(ServiceType::Full->value)
                        ->columns(2)
                        ->columnSpanFull()
                        ->required()
                        ->live(),
                    CheckboxList::make('service_days')
                        ->label('Hari Layanan')
                        ->options(TransServiceContract::DAY_NAMES)
                        ->columns(7)
                        ->columnSpanFull()
                        ->helperText('Pilih minimal 1 hari. LKH hanya dibuat di hari yang dipilih.')
                        ->visible(fn (Get $get): bool => self::typeValue($get('service_type')) === ServiceType::Half->value)
                        ->required(fn (Get $get): bool => self::typeValue($get('service_type')) === ServiceType::Half->value),
                    Select::make('start_date')
                        ->label('Mulai Pelaksanaan')
                        ->helperText('Pelaksanaan selalu dimulai tanggal 1.')
                        ->options(fn (Get $get, ?TransServiceContract $record): array => self::startMonthOptions($record?->start_date?->toDateString(), $get('transaction_date')))
                        ->required()
                        ->live(),
                    TextInput::make('duration_months')
                        ->label('Lama Kontrak')
                        ->integer()
                        ->suffix('bulan')
                        ->minValue(TermScheduleRules::MIN_MONTHLY_TERMS)
                        ->default(fn (): int => self::orderTermCount(TransProjectHd::query()->find(request()->integer('project'))) ?: TermScheduleRules::MIN_MONTHLY_TERMS)
                        // Satu periode = satu termin bulanan sales order, jadi lama kontrak dikunci sama dengan jumlah termin.
                        ->readOnly(fn (Get $get, ?TransServiceContract $record): bool => (int) self::orderTermCount(self::contractProject($record, $get('project_hd_id'))) > 0)
                        ->helperText(fn (Get $get, ?TransServiceContract $record): string => ($count = (int) self::orderTermCount(self::contractProject($record, $get('project_hd_id')))) > 0
                            ? sprintf('Mengikuti jumlah termin bulanan di sales order (%d termin). Berakhir di akhir bulan terakhir.', $count)
                            : 'Minimal 12 bulan. Berakhir di akhir bulan terakhir.')
                        ->required()
                        ->live(onBlur: true),
                    Callout::make('Masa kontrak')
                        ->info()
                        ->description(fn (Get $get, ?TransServiceContract $record): string => self::summary(
                            $get('start_date'),
                            $get('duration_months'),
                            self::orderTermCount(self::contractProject($record, $get('project_hd_id'))),
                        ))
                        ->columnSpanFull(),
                ]),

            Section::make('Penanggung Jawab')
                ->icon('heroicon-o-user-circle')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('supervisor_employee_id')
                        ->label('Supervisor')
                        ->helperText('Tercetak di "Diperiksa oleh" pada Laporan Pemeliharaan. Hanya karyawan berjabatan Supervisor di perusahaan project.')
                        ->options(fn (Get $get, ?TransServiceContract $record): array => self::employeeOptions(EmployeePosition::Supervisor,
                            self::projectCompanyId($record, $get('project_hd_id')), $record?->supervisor_employee_id))
                        ->searchable(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(3),
                ]),

            Section::make('Operator Lapangan')
                ->icon('heroicon-o-user-group')
                ->description('Operator yang bertugas mengisi Lembar Kerja Harian. Pilih satu operator utama (tercetak di "Disiapkan oleh").')
                ->columnSpanFull()
                ->visibleOn('create')
                ->schema([
                    Repeater::make('operators')
                        ->label('Operator')
                        ->hiddenLabel()
                        ->addActionLabel('Tambah Operator')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(2)
                        ->schema([
                            Select::make('employee_id')
                                ->label('Operator')
                                ->options(fn (Get $get): array => self::employeeOptions(EmployeePosition::Operator, self::projectCompanyId(null, $get('../../project_hd_id'))))
                                ->searchable()
                                ->required(),
                            Toggle::make('is_primary')
                                ->label('Operator Utama')
                                ->inline(false),
                        ]),
                ]),
        ]);
    }

    /**
     * Project Support Service berjalan yang belum punya kontrak. Saat ubah kontrak, project kontrak itu sendiri ikut
     * ditampilkan agar terbaca namanya (bukan ID) dan lolos validasi pilihan.
     *
     * @return array<int, string>
     */
    public static function projectOptions(?int $currentProjectId = null): array
    {
        return ProjectCompanyScope::apply(TransProjectHd::query())
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $available) => $available
                    ->whereHas('projectType', fn (Builder $type) => $type->where('category', ProjectCategory::SupportService->value))
                    ->whereHas('status', fn (Builder $status) => $status->where('code', ProjectStatus::OnProgress->value))
                    ->whereDoesntHave('serviceContract', fn (Builder $contract) => $contract->withTrashed()))
                ->when($currentProjectId !== null, fn (Builder $current) => $current->orWhereKey($currentProjectId)))
            ->with('client')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (TransProjectHd $project): array => [$project->id => $project->code.' — '.$project->project_name.' ('.$project->client?->name.')'])
            ->all();
    }

    /**
     * Karyawan aktif berjabatan tertentu di perusahaan project (operator dan supervisor mengikuti perusahaan pelaksana
     * Support Service). Karyawan yang sudah terpilih tetap ditampilkan walau jabatan atau perusahaannya berubah.
     *
     * @return array<int, string>
     */
    public static function employeeOptions(EmployeePosition $position, ?int $companyId, int|string|null $selectedId = null): array
    {
        return MsEmployee::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $active) => $active->activeWithPosition($position)
                    ->when($companyId !== null, fn (Builder $company) => $company->where('company_id', $companyId)))
                ->when(filled($selectedId), fn (Builder $selected) => $selected->orWhereKey($selectedId)))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** Perusahaan project kontrak; null bila project belum dipilih (pilihan belum dibatasi). */
    public static function projectCompanyId(?TransServiceContract $record, mixed $projectId): ?int
    {
        $companyId = $record?->project?->company_id
            ?? (filled($projectId) ? TransProjectHd::query()->whereKey($projectId)->value('company_id') : null);

        return $companyId !== null ? (int) $companyId : null;
    }

    private static function typeValue(mixed $state): ?string
    {
        return $state instanceof ServiceType ? $state->value : $state;
    }

    /**
     * Pilihan bulan mulai pelaksanaan (tanggal 1): bulan tanggal kontrak sampai 12 bulan sesudahnya. Bulan sebelum
     * tanggal kontrak tidak ditawarkan karena ditolak ServicePeriodPlanner.
     *
     * @return array<string, string>
     */
    public static function startMonthOptions(?string $current = null, ?string $contractDate = null): array
    {
        $first = (filled($contractDate) ? CarbonImmutable::parse($contractDate) : CarbonImmutable::today())->startOfMonth();
        $months = collect(range(0, 12))->map(fn (int $offset): CarbonImmutable => $first->addMonths($offset));

        if ($current !== null) {
            $months->prepend(CarbonImmutable::parse($current));
        }

        return $months->unique(fn (CarbonImmutable $month): string => $month->toDateString())
            ->sortBy(fn (CarbonImmutable $month): string => $month->toDateString())
            ->mapWithKeys(fn (CarbonImmutable $month): array => [$month->toDateString() => '1 '.$month->locale('id')->translatedFormat('F Y')])
            ->all();
    }

    /** Akhir pelaksanaan = akhir bulan ke-n sejak bulan mulai. */
    public static function endDate(string $start, int|string $months): string
    {
        return CarbonImmutable::parse($start)->startOfMonth()->addMonthsNoOverflow(max(1, (int) $months) - 1)->endOfMonth()->toDateString();
    }

    /** Project kontrak: dari record saat ubah, atau dari pilihan project saat buat. */
    private static function contractProject(?TransServiceContract $record, mixed $projectId): ?TransProjectHd
    {
        return $record?->project ?? (filled($projectId) ? TransProjectHd::query()->find($projectId) : null);
    }

    /** Jumlah termin sales order project; harus sama dengan lama kontrak. */
    private static function orderTermCount(?TransProjectHd $project): ?int
    {
        return $project?->order?->terms()->count();
    }

    private static function summary(mixed $start, mixed $months, ?int $orderTermCount = null): string
    {
        if (blank($start) || blank($months) || (int) $months < 1) {
            return 'Akhir pelaksanaan dan tanggal pengingat perpanjangan dihitung setelah bulan mulai dan lama kontrak diisi.';
        }

        try {
            $endDate = CarbonImmutable::parse(self::endDate((string) $start, $months));
        } catch (Throwable) {
            return '';
        }

        $summary = sprintf(
            'Berakhir %s (%d bulan). Pengingat perpanjangan ke Marketing: %s.',
            $endDate->locale('id')->translatedFormat('d F Y'),
            (int) $months,
            ServicePeriodPlanner::renewalReminderDate($endDate)->locale('id')->translatedFormat('d F Y'),
        );

        if ($orderTermCount === null) {
            return $summary;
        }

        return $orderTermCount === (int) $months
            ? $summary.sprintf(' Sales order memiliki %d termin bulanan, sesuai lama kontrak.', $orderTermCount)
            : $summary.sprintf(' Perhatian: sales order memiliki %d termin bulanan; lama kontrak harus %d bulan.', $orderTermCount, $orderTermCount);
    }
}
