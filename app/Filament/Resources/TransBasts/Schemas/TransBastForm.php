<?php

namespace App\Filament\Resources\TransBasts\Schemas;

use App\Enums\ProjectCategory;
use App\Enums\Status\ProjectStatus;
use App\Filament\Forms\Components\TransactionDatePicker;
use App\Models\MsEmployee;
use App\Models\TransBast;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\Project\ProjectCompanyScope;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TransBastForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Referensi')->visibleOn('create')->columnSpanFull()->columns(2)->schema([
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
                        self::fillFromProject($get, $set);
                    }),
                TextInput::make('project_client')->label('Klien')->disabled()->dehydrated(false)
                    ->default(fn (): ?string => self::requestedProject()?->client?->name),
                Select::make('project_dt_id')->label('Tahap Project')->searchable()->live()
                    ->helperText('Opsional. Pilih bila serah terima hanya untuk satu tahap; nama dan periode pekerjaan mengikuti tahap itu.')
                    ->options(fn (Get $get): array => TransProjectDt::query()->where('project_hd_id', $get('project_id'))
                        // BAST per tahap besar (mis. BAST I); sub-pekerjaan Konstruksi tidak ditawarkan.
                        ->whereNull('parent_id')
                        ->orderBy('sequence')->pluck('work_name', 'id')->all())
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::fillFromProject($get, $set))
                    ->columnSpanFull(),
            ]),
            Section::make('Informasi BAST')->columns(2)->columnSpanFull()->schema([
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
                Textarea::make('work_report')->label('Laporan Pekerjaan')->rows(4)->columnSpanFull(),
            ]),
            Section::make('Para Pihak')->columns(2)->columnSpanFull()->schema([
                Select::make('handover_by')->label('Pihak yang Menyerahkan')->searchable()->required()->columnSpanFull()
                    ->options(fn () => MsEmployee::query()->where('active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn (): ?int => self::requestedProject()?->pic_employee_id)
                    ->helperText('Bawaan: PIC project.'),
                TextInput::make('receiver_name')->label('Nama Penerima')->required()->maxLength(128),
                TextInput::make('receiver_position')->label('Jabatan Penerima')->maxLength(128),
                Textarea::make('notes')->label('Catatan')->helperText('Catatan internal, tidak dicetak di dokumen.')->columnSpanFull(),
            ]),
        ]);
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

        $set('work_name', $stage?->work_name ?? $project->project_name);
        $set('period_start', ($stage?->start_date ?? $project->start_date)?->toDateString());
        $set('period_end', ($stage?->end_date ?? $project->end_date)?->toDateString());

        if (blank($get('handover_by'))) {
            $set('handover_by', $project->pic_employee_id);
        }
    }
}
