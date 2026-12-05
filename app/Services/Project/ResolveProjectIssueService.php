<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransProjectIssue;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveProjectIssueService
{
    public function __construct(public CompleteProjectService $completeProject) {}

    public function execute(TransProjectIssue $issue, string $resolutionNotes): TransProjectIssue
    {
        return DB::transaction(function () use ($issue, $resolutionNotes): TransProjectIssue {
            [, $project] = ProjectMutation::lockProject($issue->project);
            $user = auth()->user();

            $issue = $project->issues()->lockForUpdate()->findOrFail($issue->id);
            $issue->setRelation('project', $project);

            if (! ProjectIssueAccess::canResolve($issue, $user)) {
                throw new DomainException($project->isSupportService()
                    ? 'Kendala ini hanya dapat diselesaikan oleh '.ProjectIssueAccess::resolverLabel($issue).'.'
                    : 'Kendala hanya dapat diselesaikan PPIC atau Owner.');
            }

            if ($issue->status?->code !== ProjectIssueStatus::Open->value) {
                throw new DomainException('Kendala sudah terselesaikan.');
            }

            $resolutionNotes = trim($resolutionNotes);
            if ($resolutionNotes === '') {
                throw ValidationException::withMessages(['resolution_notes' => 'Catatan penyelesaian wajib diisi.']);
            }

            $issue->update([
                'resolved_at' => now(),
                'resolved_by' => $user->id,
                'resolution_notes' => $resolutionNotes,
                'status_id' => ProjectMutation::statusId(ProjectIssueStatus::type()->value, ProjectIssueStatus::Resolved->value),
            ]);

            if ($project->status?->code === ProjectStatus::Blocked->value && ! $project->hasOpenIssue()) {
                ProjectMutation::recordIssueTransition($project, ProjectStatus::OnProgress, $resolutionNotes);

                // Progres bisa sudah 100% selama Terkendala (mis. periode terakhir Support Service ditutup saat
                // layanan ditangguhkan): cek ulang agar project Selesai dan SO tertutup bila termin lunas (T-05).
                $this->completeProject->execute($project->refresh());
            }

            return $issue->refresh();
        });
    }
}
