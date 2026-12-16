<?php

namespace App\Filament\Resources\TransProjectHds\RelationManagers;

use App\Enums\RoleName;
use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\MsDocument;
use App\Models\TransProjectDt;
use App\Models\TransProjectIssue;
use App\Services\Project\OpenProjectIssueService;
use App\Services\Project\ProjectIssueAccess;
use App\Services\Project\ResolveProjectIssueService;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IssuesRelationManager extends RelationManager
{
    protected static string $relationship = 'issues';

    protected static ?string $modelLabel = 'kendala';

    protected static ?string $title = 'Kendala';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('issue_date', 'desc')->columns([
            TextColumn::make('issue_date')->label('Tanggal Kendala')->date('d M Y')->sortable(),
            TextColumn::make('description')->label('Uraian')->limit(80),
            TextColumn::make('stage.work_name')->label('Tahap Terkait')
                ->hidden(fn (): bool => $this->getOwnerRecord()->isSupportService()),
            TextColumn::make('status.code')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => ProjectIssueStatus::from($state)->label())
                ->color(fn (string $state): string => ProjectIssueStatus::from($state)->color()),
            TextColumn::make('raised_by_role')->label('Dicatat (Role)')->placeholder('-')
                ->formatStateUsing(fn (?string $state): string => $state === RoleName::SuperAdmin->value ? 'Super Admin' : (string) $state),
            TextColumn::make('resolvedBy.name')->label('Diselesaikan Oleh'),
            TextColumn::make('resolved_at')->label('Diselesaikan Pada')->dateTime('d M Y H:i'),
        ])->headerActions([
            Action::make('openIssue')->label('Catat Kendala')
                ->visible(fn (): bool => ProjectIssueAccess::canOpen($this->getOwnerRecord(), auth()->user()) && in_array($this->getOwnerRecord()->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true))
                ->schema([
                    DatePicker::make('issue_date')->label('Tanggal Kendala')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                    Select::make('project_dt_id')->label('Tahap Terkait')->searchable()
                        ->options(fn () => $this->stageOptions())
                        ->hidden(fn (): bool => $this->getOwnerRecord()->isSupportService()),
                    Textarea::make('description')->label('Uraian Kendala')->required(),
                    FileUpload::make('attachments')->label('Lampiran')->multiple()
                        ->disk('local')->visibility('private')->directory(fn (): string => $this->attachmentDirectory())
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)
                        ->storeFileNamesIn('attachment_names')->preventFilePathTampering(),
                ])->action(function (array $data, Action $action): void {
                    abort_unless(ProjectIssueAccess::canOpen($this->getOwnerRecord(), auth()->user()), 403);

                    try {
                        DB::transaction(function () use ($data): void {
                            $issue = app(OpenProjectIssueService::class)->execute($this->getOwnerRecord(), $data);
                            foreach ($data['attachments'] ?? [] as $path) {
                                abort_unless(dirname($path) === $this->attachmentDirectory(), 422);
                                $issue->documents()->create([
                                    'name' => Str::limit(basename($data['attachment_names'][$path] ?? $path), 128, ''),
                                    'file_path' => $path,
                                ]);
                            }
                        });
                    } catch (DomainException|ValidationException $exception) {
                        Notification::make()->title($this->errorMessage($exception))->danger()->send();
                        $action->halt();

                        return;
                    }

                    $this->reloadProject();
                }),
        ])->recordActions([
            Action::make('resolve')->label('Selesaikan')
                ->visible(fn (TransProjectIssue $record): bool => $record->status?->code === ProjectIssueStatus::Open->value
                    && ProjectIssueAccess::canResolve($record, auth()->user()))
                ->modalHeading('Selesaikan kendala')
                ->modalDescription(fn (TransProjectIssue $record): string => sprintf('%s · %s', $record->issue_date?->translatedFormat('d M Y') ?? '—',
                    str($record->description)->limit(160)))
                ->schema([Textarea::make('resolution_notes')->label('Catatan Penyelesaian')->required()])
                ->action(function (TransProjectIssue $record, array $data, Action $action): void {
                    abort_unless(ProjectIssueAccess::canResolve($record, auth()->user()), 403);

                    try {
                        app(ResolveProjectIssueService::class)->execute($record, $data['resolution_notes']);
                    } catch (DomainException|ValidationException $exception) {
                        Notification::make()->title($this->errorMessage($exception))->danger()->send();
                        $action->halt();

                        return;
                    }

                    $this->reloadProject();
                }),
            ViewAction::make()->label('Detail')->schema([
                Grid::make(2)->schema([
                    TextEntry::make('issue_date')->label('Tanggal Kendala')->date('d M Y'),
                    TextEntry::make('status.name')->label('Status'),
                    TextEntry::make('stage.work_name')->label('Tahap Terkait')->placeholder('—')->columnSpanFull()
                        ->hidden(fn (): bool => $this->getOwnerRecord()->isSupportService()),
                    TextEntry::make('description')->label('Uraian Kendala')->columnSpanFull(),
                    TextEntry::make('resolvedBy.name')->label('Diselesaikan Oleh')->placeholder('—'),
                    TextEntry::make('resolved_at')->label('Diselesaikan Pada')->dateTime('d M Y H:i')->placeholder('—'),
                    TextEntry::make('resolution_notes')->label('Catatan Penyelesaian')->placeholder('—')->columnSpanFull(),
                    RepeatableEntry::make('documents')->label('Lampiran')->placeholder('—')->columnSpanFull()->schema([
                        TextEntry::make('name')->label('Lihat Lampiran')->openUrlInNewTab()
                            ->url(fn (MsDocument $record): ?string => dirname($record->file_path) === $this->attachmentDirectory()
                                ? Storage::disk('local')->temporaryUrl($record->file_path, now()->addMinutes(5))
                                : null),
                    ]),
                ]),
            ]),
        ]);
    }

    /**
     * Pilihan tahap terkait. Konstruksi memakai label "{urutan}. {nama}" dan hanya sub-pekerjaan yang belum
     * dicentang selesai; Konsultan tetap semua tahap dengan nama saja.
     *
     * @return array<int, string>
     */
    private function stageOptions(): array
    {
        $project = $this->getOwnerRecord();
        $stages = $project->stages()->with('status')->orderBy('sequence')->get(['id', 'parent_id', 'sequence', 'work_name', 'status_id']);

        if (! $project->isConstruction()) {
            return $stages->pluck('work_name', 'id')->all();
        }

        // Konstruksi: baris daun (sub-pekerjaan, atau tahap tanpa sub) dengan nomor tampilan, mis. "1.1 Personel".
        $numbers = TransProjectDt::displayNumbers($stages);
        $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id');

        return $stages->reject(fn (TransProjectDt $stage): bool => $parentIds->contains($stage->id) || $stage->isChecked())
            ->mapWithKeys(fn (TransProjectDt $stage): array => [$stage->id => $numbers[$stage->id].' '.$stage->work_name])
            ->all();
    }

    private function attachmentDirectory(): string
    {
        return 'documents/project-issue/'.$this->getOwnerRecord()->getKey();
    }

    /** Muat ulang halaman project (status dan banner ikut berubah) dengan tab Kendala tetap aktif. */
    private function reloadProject(): void
    {
        $key = array_search(static::class, TransProjectHdResource::getRelations(), true);

        $this->redirect(TransProjectHdResource::getUrl('view', [
            'record' => $this->getOwnerRecord(),
            'relation' => $key === false ? null : (string) $key,
            // Parameter (bukan #hash): URL yang hanya beda hash tidak memuat ulang halaman, sehingga status project basi.
            'gulir' => 'tab',
        ]));
    }

    /** Pesan pertama dari error service, agar tampil sebagai notifikasi di modal. */
    private function errorMessage(DomainException|ValidationException $exception): string
    {
        return $exception instanceof ValidationException
            ? (string) Arr::first(Arr::flatten($exception->errors()))
            : $exception->getMessage();
    }
}
