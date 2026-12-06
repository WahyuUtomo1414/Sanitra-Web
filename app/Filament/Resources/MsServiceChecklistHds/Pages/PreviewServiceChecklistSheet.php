<?php

namespace App\Filament\Resources\MsServiceChecklistHds\Pages;

use App\Enums\ServiceChecklistSection;
use App\Filament\Resources\MsServiceChecklistHds\MsServiceChecklistHdResource;
use App\Models\MsServiceChecklistDt;
use App\Models\MsServiceChecklistHd;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Tampilan baca saja daftar pekerjaan aktif dalam bentuk Lembar Kerja Harian, mengikuti template Excel Sanitra
 * ("Lembar Kerja Harian (1).xlsx", Sheet2). Hanya pratinjau: pengisian LKH tetap lewat halaman Isi LKH.
 */
class PreviewServiceChecklistSheet extends Page
{
    protected static string $resource = MsServiceChecklistHdResource::class;

    protected string $view = 'filament.resources.ms-service-checklist-hds.preview-sheet';

    public static function canAccess(array $parameters = []): bool
    {
        return MsServiceChecklistHdResource::canViewAny();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Tampilan Lembar Kerja Harian';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Pratinjau daftar pekerjaan aktif seperti lembar Excel. Hanya untuk dilihat; LKH diisi operator lewat menu Isi LKH.';
    }

    public function getBreadcrumbs(): array
    {
        return [
            MsServiceChecklistHdResource::getUrl() => 'Daftar Pekerjaan IPAL',
            'Tampilan LKH',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->color('gray')
                ->url(MsServiceChecklistHdResource::getUrl()),
        ];
    }

    /**
     * Bagian A-D dengan grup aktif berurutan. Bagian tanpa grup master (D. Lain-lain) tetap tampil dengan baris kosong,
     * sama seperti lembar Excel.
     *
     * @return list<array{code: string, label: string, groups: list<array{number: int, name: string, single: bool, tasks: list<string>}>}>
     */
    public function sections(): array
    {
        $groups = MsServiceChecklistHd::query()
            ->where('active', true)
            ->ordered()
            ->with(['details' => fn ($query) => $query->where('active', true)])
            ->get()
            ->groupBy(fn (MsServiceChecklistHd $group): string => $group->section->value);

        return collect(ServiceChecklistSection::cases())
            ->map(fn (ServiceChecklistSection $section): array => [
                'code' => $section->value,
                'label' => $section->label(),
                'groups' => ($groups->get($section->value) ?? collect())->values()
                    ->map(fn (MsServiceChecklistHd $group, int $index): array => [
                        'number' => $index + 1,
                        'name' => $group->group_name,
                        'single' => $group->is_single_row,
                        'tasks' => $group->details->map(fn (MsServiceChecklistDt $task): string => $task->task_name)->values()->all(),
                    ])->all(),
            ])->all();
    }
}
