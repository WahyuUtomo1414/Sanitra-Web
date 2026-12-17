<?php

namespace App\Filament\Resources\TransBasts\Schemas;

use App\Enums\BastAnswer;
use App\Enums\BastKind;
use App\Enums\ProjectCategory;
use App\Enums\Status\ProjectStatus;
use App\Filament\Forms\Components\TransactionDatePicker;
use App\Models\MsBastTemplate;
use App\Models\MsEmployee;
use App\Models\TransBast;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Bast\BastDocument;
use App\Services\Project\ProjectCompanyScope;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class TransBastForm
{
    public static function configure(Schema $schema): Schema
    {
        $reference = Section::make('Referensi')->visibleOn('create')->columnSpanFull()->columns(2)->schema([
            ToggleButtons::make('kind')->label('Jenis BAST')->required()->live()->inline()->columnSpanFull()
                ->options(BastKind::options())
                ->icons([BastKind::Inspection->value => Heroicon::OutlinedClipboardDocumentCheck, BastKind::Direct->value => Heroicon::OutlinedDocumentCheck])
                ->default(BastKind::Inspection->value)
                ->helperText(fn (Get $get): string => BastKind::tryFrom((string) $get('kind'))?->description() ?? ''),
            Select::make('project_id')->label('Project')->searchable()->live()->required()
                ->default(fn (): ?int => request()->integer('project') ?: null)
                ->getSearchResultsUsing(fn (string $search): array => self::projects()
                    ->where(fn (Builder $query) => $query->where('code', 'like', '%'.$search.'%')
                        ->orWhere('project_name', 'like', '%'.$search.'%'))
                    ->limit(50)->get()
                    ->mapWithKeys(fn (TransProjectHd $project): array => [$project->id => self::projectLabel($project)])->all())
                ->getOptionLabelUsing(fn ($value): ?string => ($project = self::projects()->find($value)) ? self::projectLabel($project) : null)
                ->afterStateUpdated(function (Get $get, Set $set): void {
                    $set('project_dt_id', null);
                    $set('template_id', null);
                    self::fillFromProject($get, $set);
                }),
            TextInput::make('project_client')->label('Klien')->disabled()->dehydrated(false)
                ->default(fn (): ?string => self::requestedProject()?->client?->name),
            Select::make('project_dt_id')->label('Tahap Pekerjaan')->searchable()->live()->required()
                ->helperText('Nama dan periode pekerjaan diisi dari tahap ini.')
                ->disabled(fn (Get $get): bool => blank($get('project_id')))
                ->placeholder(fn (Get $get): string => blank($get('project_id')) ? 'Pilih project dulu' : 'Pilih tahap')
                ->options(fn (Get $get): array => TransProjectDt::query()->where('project_hd_id', $get('project_id'))
                    // BAST per tahap besar (mis. BAST I); sub-pekerjaan Konstruksi tidak ditawarkan.
                    ->whereNull('parent_id')
                    ->orderBy('sequence')->pluck('work_name', 'id')->all())
                ->afterStateUpdated(fn (Get $get, Set $set) => self::fillFromProject($get, $set))
                ->columnSpanFull(),
            Select::make('template_id')->label('Template BAST')->columnSpanFull()
                ->visible(fn (Get $get): bool => self::isInspection($get))->required(fn (Get $get): bool => self::isInspection($get))
                ->helperText('Butir pemeriksaan template disalin ke BAST ini, lalu diisi Ya/Tidak setelah disimpan.')
                ->options(fn (Get $get): array => MsBastTemplate::query()
                    ->usableFor(self::projects()->find($get('project_id'))?->project_type_id)
                    ->whereHas('details')
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->disabled(fn (Get $get): bool => blank($get('project_id')))
                ->placeholder(fn (Get $get): string => blank($get('project_id')) ? 'Pilih project dulu' : 'Pilih template'),
        ]);

        $information = [
            TransactionDatePicker::make('transaction_date')->label('Tanggal')->required()->default(today())
                ->notBeforeSource(function (Get $get, ?TransBast $record): ?array {
                    $project = $record?->reference ?? TransProjectHd::query()->find($get('project_id'));

                    return $project instanceof TransProjectHd ? ['date' => $project->transaction_date, 'label' => 'Project'] : null;
                }, 'BAST'),
            TextInput::make('place')->label('Tempat')->required()->maxLength(128)->default('Tangerang Selatan'),
            TextInput::make('work_name')->label('Nama Pekerjaan')->required()->maxLength(255)->columnSpanFull()
                ->default(fn (): ?string => self::requestedProject()?->project_name),
            DatePicker::make('period_start')->label('Periode Mulai')->native(false)
                ->default(fn (): ?string => self::requestedProject()?->start_date?->toDateString()),
            DatePicker::make('period_end')->label('Periode Selesai')->native(false)->afterOrEqual('period_start')
                ->default(fn (): ?string => self::requestedProject()?->end_date?->toDateString()),
            // Nilai terakhir yang diisi otomatis; isian yang sudah diubah pengguna tidak ditimpa saat tahap diganti.
            Hidden::make('auto_work_name')->dehydrated(false)
                ->default(fn (): ?string => self::requestedProject()?->project_name),
            Hidden::make('auto_period_start')->dehydrated(false)
                ->default(fn (): ?string => self::requestedProject()?->start_date?->toDateString()),
            Hidden::make('auto_period_end')->dehydrated(false)
                ->default(fn (): ?string => self::requestedProject()?->end_date?->toDateString()),
            Textarea::make('work_report')->label('Laporan Pekerjaan')->rows(4)->columnSpanFull(),
        ];

        $inspection = [
            TextEntry::make('items_progress')->hiddenLabel()->weight(FontWeight::Medium)
                ->state(fn (Get $get): string => self::inspectionProgress($get('items'))),
            // Satu kartu per butir supaya nyaman diisi dari HP di lokasi serah terima.
            Repeater::make('items')->label('Butir Pemeriksaan')->hiddenLabel()
                ->addable(false)->deletable(false)->reorderable(false)->cloneable(false)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    // UpdateBastService hanya membaca id, answer, notes, photo_path.
                    Hidden::make('id'),
                    ...collect(['sequence', 'question', 'is_required', 'allow_photo'])
                        ->map(fn (string $field): Hidden => Hidden::make($field))->all(),
                    // Pertanyaan di dalam kartu (bukan judul item) supaya teks panjang turun baris di HP.
                    // Nama beda dari Hidden 'question' agar tidak saling menimpa.
                    TextEntry::make('question_label')->label('Butir')->hiddenLabel()->weight(FontWeight::Medium)->columnSpanFull()
                        ->state(fn (Get $get): string => $get('sequence').'. '.$get('question').($get('is_required') ? ' *' : '')),
                    ToggleButtons::make('answer')->label('Jawaban')->inline()->live()
                        ->options(BastAnswer::options())
                        ->icons([BastAnswer::Ya->value => Heroicon::OutlinedCheck, BastAnswer::Tidak->value => Heroicon::OutlinedXMark])
                        ->colors([BastAnswer::Ya->value => 'success', BastAnswer::Tidak->value => 'danger']),
                    TextInput::make('notes')->label('Catatan')->placeholder('Opsional')->maxLength(65535),
                    FileUpload::make('photo_path')->label('Foto')->image()->columnSpanFull()->helperText('Opsional. JPG atau PNG, maksimal 5 MB; bisa langsung dari kamera HP.')
                        ->visible(fn (Get $get): bool => (bool) $get('allow_photo'))
                        ->disk('local')->visibility('private')->maxSize(5120)->preventFilePathTampering()
                        ->directory(fn (?TransBast $record): string => BastDocument::photoDirectory($record ?? new TransBast)),
                ]),
        ];

        $parties = [
            Select::make('handover_by')->label('Pihak yang Menyerahkan')->searchable()->required()->columnSpanFull()
                ->options(fn () => MsEmployee::query()->where('active', true)->orderBy('name')->pluck('name', 'id'))
                ->default(fn (): ?int => self::requestedProject()?->pic_employee_id)
                ->helperText('Bawaan: PIC project.'),
            TextInput::make('receiver_name')->label('Nama Penerima')->required()->maxLength(128),
            TextInput::make('receiver_position')->label('Jabatan Penerima')->maxLength(128),
            Textarea::make('notes')->label('Catatan')->helperText('Catatan internal, tidak dicetak di dokumen.')->columnSpanFull(),
        ];

        if ($schema->getOperation() !== 'edit') {
            return $schema->components([
                $reference,
                Section::make('Informasi BAST')->columns(2)->columnSpanFull()->schema($information),
                Section::make('Para Pihak')->columns(2)->columnSpanFull()->schema($parties),
            ]);
        }

        // Ubah BAST dibagi per langkah supaya tidak perlu menggulir jauh (terutama dari HP). Langkah bisa diklik
        // langsung dan tombol Simpan tetap di bawah, jadi isian bisa disimpan dari langkah mana pun.
        return $schema->components([
            Wizard::make([
                Step::make('Informasi')->icon(Heroicon::OutlinedDocumentText)
                    ->columns(['default' => 1, 'md' => 2])->schema($information),
                Step::make('Butir Pemeriksaan')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->description('Ya/Tidak, catatan, foto')
                    ->visible(fn (?TransBast $record): bool => $record?->items()->exists() ?? false)
                    ->schema($inspection),
                Step::make('Para Pihak')->icon(Heroicon::OutlinedUserGroup)
                    ->columns(['default' => 1, 'md' => 2])->schema($parties),
            ])->skippable()->persistStepInQueryString()->columnSpanFull(),
        ]);
    }

    /**
     * Ringkasan di atas butir, mis. "2 dari 3 butir wajib terjawab", supaya pengisi tahu sisa butirnya.
     *
     * @param  array<array-key, array<string, mixed>>|null  $items
     */
    private static function inspectionProgress(?array $items): string
    {
        $required = collect($items ?? [])->filter(fn (array $item): bool => (bool) ($item['is_required'] ?? false));
        $answered = $required->filter(fn (array $item): bool => filled($item['answer'] ?? null))->count();

        return $answered.' dari '.$required->count().' butir wajib terjawab. BAST menjadi Lengkap dan PDF dapat dicetak setelah semua butir wajib terjawab.';
    }

    /**
     * Project dari parameter URL ?project=; dipakai sebagai nilai awal form Create.
     * Isian lewat afterStateHydrated tertimpa saat field berikutnya di-hydrate, jadi memakai default().
     */
    private static function requestedProject(): ?TransProjectHd
    {
        $id = request()->integer('project');

        return $id > 0 ? self::projects()->with('client')->find($id) : null;
    }

    private static function isInspection(Get $get): bool
    {
        return BastKind::tryFrom((string) $get('kind')) !== BastKind::Direct;
    }

    private static function projects(): Builder
    {
        return ProjectCompanyScope::apply(TransProjectHd::query())->whereHas('status', fn (Builder $query) => $query->where('type', ProjectStatus::type()->value)
            ->where('code', '!=', ProjectStatus::Cancelled->value))
            // Support Service tidak memakai BAST (bukti pekerjaan: Laporan Pemeliharaan per periode).
            ->whereHas('projectType', fn (Builder $query) => $query->where('category', '!=', ProjectCategory::SupportService->value));
    }

    private static function projectLabel(TransProjectHd $project): string
    {
        return $project->code.' · '.$project->project_name;
    }

    /** Isi klien, nama pekerjaan, dan periode dari tahap yang dipilih, atau dari project bila tahap kosong. */
    private static function fillFromProject(Get $get, Set $set): void
    {
        $project = self::projects()->with('client')->find($get('project_id'));
        $set('project_client', $project?->client?->name);

        if ($project === null) {
            return;
        }

        $stage = $project->stages()->find($get('project_dt_id'));

        self::fillUnlessEdited($get, $set, 'work_name', $stage?->work_name ?? $project->project_name);
        self::fillUnlessEdited($get, $set, 'period_start', ($stage?->start_date ?? $project->start_date)?->toDateString());
        self::fillUnlessEdited($get, $set, 'period_end', ($stage?->end_date ?? $project->end_date)?->toDateString());

        if (blank($get('handover_by'))) {
            $set('handover_by', $project->pic_employee_id);
        }
    }

    /**
     * Isi field dari project/tahap hanya bila masih kosong atau masih sama dengan isian otomatis sebelumnya,
     * supaya Nama Pekerjaan dan periode yang sudah diketik pengguna tidak hilang saat tahap diganti.
     */
    private static function fillUnlessEdited(Get $get, Set $set, string $field, ?string $value): void
    {
        $current = $get($field);

        if (filled($current) && $current !== $get('auto_'.$field)) {
            return;
        }

        $set($field, $value);
        $set('auto_'.$field, $value);
    }
}
