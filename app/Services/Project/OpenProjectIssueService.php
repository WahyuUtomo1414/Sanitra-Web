<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OpenProjectIssueService
{
    /** @param array<string, mixed> $data */
    public function execute(TransProjectHd $project, array $data): TransProjectIssue
    {
        $data = Validator::make($data, [
            'issue_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'project_dt_id' => ['nullable', 'integer'],
        ])->validate();

        return DB::transaction(function () use ($project, $data): TransProjectIssue {
            [, $project] = ProjectMutation::lockProject($project);
            $user = auth()->user();

            if (! ProjectIssueAccess::canOpen($project, $user)) {
                throw new DomainException($project->isSupportService()
                    ? 'Kendala project Support Service hanya dapat dicatat Finance atau Teknis.'
                    : 'Anda tidak memiliki izin mencatat kendala.');
            }

            $status = ProjectStatus::from($project->status->code);
            if (! in_array($status, [ProjectStatus::OnProgress, ProjectStatus::Blocked], true)) {
                throw new DomainException('Kendala hanya dapat dicatat pada project yang sedang berjalan.');
            }

            if (isset($data['project_dt_id']) && ! $project->stages()->lockForUpdate()->find($data['project_dt_id'])) {
                throw ValidationException::withMessages(['project_dt_id' => 'Tahap tidak termasuk project ini.']);
            }

            $issue = $project->issues()->create([
                ...$data,
                'raised_by_role' => $user ? ProjectIssueAccess::raisedByRole($project, $user) : null,
                'status_id' => ProjectMutation::statusId(ProjectIssueStatus::type()->value, ProjectIssueStatus::Open->value),
            ]);

            if ($status === ProjectStatus::OnProgress) {
                ProjectMutation::recordIssueTransition($project, ProjectStatus::Blocked, $issue->description);
            }

            return $issue;
        });
    }
}
