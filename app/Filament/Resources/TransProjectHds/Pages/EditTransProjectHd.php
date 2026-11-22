<?php

namespace App\Filament\Resources\TransProjectHds\Pages;

use App\Enums\Status\ProjectStatus;
use App\Filament\Resources\TransProjectHds\TransProjectHdResource;
use App\Models\MsEmployee;
use App\Services\Project\CheckPlanningPeriodService;
use App\Services\Project\ProjectMutation;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditTransProjectHd extends EditRecord
{
    protected static string $resource = TransProjectHdResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('update', $this->record);

        if (in_array($this->record->refresh()->status?->code, [ProjectStatus::Completed->value, ProjectStatus::Cancelled->value], true)) {
            Notification::make()->title('Project yang selesai atau dibatalkan tidak dapat diubah.')->warning()->send();
            $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record]));

            return;
        }
        parent::mount($record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            [, $project] = ProjectMutation::lockProject($record);
            abort_unless(TransProjectHdResource::canEdit($project), 403);

            if (! MsEmployee::query()->whereKey($data['pic_employee_id'])
                ->where('company_id', $project->company_id)->where('active', true)->exists()) {
                throw ValidationException::withMessages(['data.pic_employee_id' => 'PIC harus karyawan aktif dari perusahaan penerbit.']);
            }

            app(CheckPlanningPeriodService::class)->execute($project, (string) $data['start_date'], (string) $data['end_date']);

            $project->update($data);

            return $project;
        });
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }
}
