<?php

namespace App\Filament\Resources\TransBastHds\Schemas;

use App\Enums\Status\ProjectStatus;
use App\Models\MsBastTemplate;
use App\Models\MsEmployee;
use App\Models\TransProjectHd;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TransBastHdForm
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
                        $set('template_id', null);
                        self::fillClient($get, $set);
                    })
                    ->afterStateHydrated(fn (Get $get, Set $set) => self::fillClient($get, $set)),
                Select::make('template_id')->label('Template BAST')->searchable()->required()
                    ->options(function (Get $get): array {
                        $typeId = self::projects()->whereKey($get('project_id'))->value('project_type_id');

                        if ($typeId === null) {
                            return [];
                        }

                        return MsBastTemplate::query()->where('active', true)
                            ->where(fn (Builder $query) => $query->whereNull('project_type_id')->orWhere('project_type_id', $typeId))
                            ->orderBy('name')->pluck('name', 'id')->all();
                    }),
                TextInput::make('project_client')->label('Klien')->disabled()->dehydrated(false),
            ]),
            Section::make('Informasi BAST')->columns(2)->columnSpanFull()->schema([
                DatePicker::make('transaction_date')->label('Tanggal')->required()->default(today())->native(false),
                Select::make('handover_by')->label('Pihak yang Menyerahkan')->searchable()->required()
                    ->options(fn () => MsEmployee::query()->where('active', true)->orderBy('name')->pluck('name', 'id')),
                TextInput::make('receiver_name')->label('Nama Penerima')->required()->maxLength(128),
                TextInput::make('receiver_position')->label('Jabatan Penerima')->required()->maxLength(128),
                Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ]),
        ]);
    }

    private static function projects(): Builder
    {
        return TransProjectHd::query()->whereHas('status', fn (Builder $query) => $query->where('type', ProjectStatus::type()->value)
            ->where('code', '!=', ProjectStatus::Cancelled->value));
    }

    private static function projectLabel(TransProjectHd $project): string
    {
        return $project->code.' · '.$project->project_name;
    }

    private static function fillClient(Get $get, Set $set): void
    {
        $project = self::projects()->with('client')->find($get('project_id'));
        $set('project_client', $project?->client?->name);
    }
}
