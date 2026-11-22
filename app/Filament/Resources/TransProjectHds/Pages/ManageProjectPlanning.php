<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\PlanningStatus;
use App\Filament\Forms\Components\PointListTextarea;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\Project\FinalizeProjectPlanningService;
use App\Services\Project\SaveProjectPlanningService;
use App\Traits\NotifiesServiceErrors;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * Halaman Planning project Konstruksi (paket B). Project selain Konstruksi → 403;
 * project Konstruksi tanpa planning (dibuat sebelum paket B) → 404.
 */
class ManageProjectPlanning extends Page
{
    use InteractsWithRecord, NotifiesServiceErrors;

    protected static string $resource = TransProjectHdResource::class;

    /** @var array<string, mixed> */
    public array $data = [];

    private ?TransProjectPlanningHd $planningCache = null;

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof TransProjectHd
            && $record->isConstruction()
            && TransProjectHdResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(static::canAccess(['record' => $this->getRecord()]), 403);
        abort_if($this->planning() === null, 404);

        $this->fillForm();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Planning — '.$this->project()->code.' '.$this->project()->project_name;
    }

    public function getBreadcrumb(): string
    {
        return 'Planning';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan')->columnSpanFull()->schema([
                Grid::make(['default' => 1, 'md' => 4])->schema([
                    TextEntry::make('planning_status')->label('Status planning')->badge()
                        ->state(fn (): string => $this->isFinal() ? PlanningStatus::Final->label() : PlanningStatus::Draft->label())
                        ->color(fn (): string => $this->isFinal() ? PlanningStatus::Final->color() : PlanningStatus::Draft->color()),
                    TextEntry::make('planning_weight')->label('Total bobot')->badge()
                        ->state(fn (): string => $this->planning()->totalWeight().' / 100')
                        ->color(fn (): string => $this->planning()->totalWeight() === 100 ? 'success' : 'danger'),
                    TextEntry::make('project_period')->label('Periode project')
                        ->state(fn (): string => $this->project()->start_date->translatedFormat('d M Y').' – '.$this->project()->end_date->translatedFormat('d M Y')),
                    TextEntry::make('planning_finalized')->label('Difinalisasi')
                        ->state(fn (): string => $this->isFinal()
                            ? ($this->planning()->finalizedBy?->name ?? '—').' · '.$this->planning()->finalized_at?->translatedFormat('d M Y H:i')
                            : '—'),
                ]),
            ]),
            Callout::make('Siap difinalisasi')->success()->columnSpanFull()
                ->visible(fn (): bool => ! $this->isFinal() && $this->missingRequirements() === []),
            Callout::make('Belum bisa difinalisasi')->danger()->columnSpanFull()
                ->description(fn (): Htmlable => new HtmlString(collect($this->missingRequirements())
                    ->map(fn (string $message): string => e($message))->implode('<br>')))
                ->visible(fn (): bool => ! $this->isFinal() && $this->missingRequirements() !== []),
            EmbeddedSchema::make('form'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $project = $this->project();
        $start = $project->start_date->toDateString();
        // Akhir hari: nilai tersimpan diisi jam saat ini oleh state cast Filament, jadi batas tanggal saja
        // akan menolak tahap yang berakhir tepat di tanggal selesai project.
        $end = $project->end_date->copy()->endOfDay()->toDateTimeString();

        return $schema->statePath('data')->disabled(fn (): bool => $this->isFinal())->components([
            Textarea::make('notes')->label('Catatan planning')->rows(2)->columnSpanFull(),
            Repeater::make('stages')->label('Tahap planning')->columnSpanFull()
                ->reorderable()->collapsible()->cloneable(false)
                ->addActionLabel('Tambah Tahap')
                ->minItems(1)
                ->itemLabel(fn (array $state, ?int $index): string => sprintf(
                    '%s%s — %s%%',
                    $index === null ? '' : ($index + 1).'. ',
                    filled($state['work_name'] ?? null) ? $state['work_name'] : 'Tahap baru',
                    $state['progress_weight'] ?? 0,
                ))
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    Hidden::make('id'),
                    TextInput::make('work_name')->label('Nama Tahap')->required()->maxLength(128)->live(onBlur: true)->columnSpan(['md' => 2]),
                    TextInput::make('progress_weight')->label('Bobot')->suffix('%')->integer()->minValue(1)->maxValue(100)->required()->live(onBlur: true),
                    DatePicker::make('start_date')->label('Mulai')->native(false)->minDate($start)->maxDate($end),
                    DatePicker::make('end_date')->label('Selesai')->native(false)->minDate($start)->maxDate($end)->afterOrEqual('start_date'),
                    PointListTextarea::make('work_detail')->label('Detail Pekerjaan')->columnSpan(['md' => 2]),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpan(['md' => 1]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToProject')->label('Kembali ke Project')->color('gray')
                ->url(fn (): string => TransProjectHdResource::getUrl('view', ['record' => $this->project()])),
            Action::make('savePlanning')->label('Simpan Draft')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => ! $this->isFinal() && Gate::allows('ManagePlanning:TransProjectHd'))
                ->action(fn () => $this->save()),
            Action::make('finalizePlanning')->label('Finalisasi')->color('success')
                ->authorize('ManagePlanning:TransProjectHd')
                ->visible(fn (): bool => ! $this->isFinal()
                    && $this->missingRequirements() === []
                    && Gate::allows('ManagePlanning:TransProjectHd'))
                ->requiresConfirmation()
                ->modalHeading('Finalisasi planning')
                ->modalDescription(fn (): string => sprintf(
                    'Planning akan dikunci sebagai baseline dan %d tahap pelaksanaan dibuat. Planning final tidak dapat diubah.',
                    $this->planning()->stages()->count(),
                ))
                ->action(fn (Action $action) => $this->finalize($action)),
        ];
    }

    public function save(): void
    {
        Gate::authorize('ManagePlanning:TransProjectHd');
        $state = $this->form->getState();

        try {
            app(SaveProjectPlanningService::class)->execute($this->planning(), $state['stages'] ?? [], $state['notes'] ?? null);
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);

            return;
        }

        $this->resetPlanning();
        $this->fillForm();
        Notification::make()->title('Planning disimpan.')->success()->send();
    }

    public function finalize(Action $action): void
    {
        Gate::authorize('ManagePlanning:TransProjectHd');

        $this->runServiceAction($action, fn () => app(FinalizeProjectPlanningService::class)->execute($this->planning()));

        Notification::make()->title('Planning difinalisasi. Tahap pelaksanaan dibuat.')->success()->send();
        $this->redirect(TransProjectHdResource::getUrl('view', ['record' => $this->project()]));
    }

    private function fillForm(): void
    {
        $planning = $this->planning();

        $this->form->fill([
            'notes' => $planning->notes,
            'stages' => $planning->stages()->get()->map(fn (TransProjectPlanningDt $stage): array => [
                'id' => $stage->id,
                'work_name' => $stage->work_name,
                'work_detail' => $stage->work_detail,
                'progress_weight' => $stage->progress_weight,
                'start_date' => $stage->start_date?->toDateString(),
                'end_date' => $stage->end_date?->toDateString(),
                'notes' => $stage->notes,
            ])->all(),
        ]);
    }

    private function project(): TransProjectHd
    {
        /** @var TransProjectHd */
        return $this->getRecord();
    }

    private function planning(): ?TransProjectPlanningHd
    {
        return $this->planningCache ??= $this->project()->planning()->with(['status', 'finalizedBy'])->first();
    }

    private function resetPlanning(): void
    {
        $this->planningCache = null;
    }

    private function isFinal(): bool
    {
        return (bool) $this->planning()?->isFinal();
    }

    /** @return list<string> */
    private function missingRequirements(): array
    {
        return app(FinalizeProjectPlanningService::class)->missingRequirements($this->planning(), $this->project());
    }
}
