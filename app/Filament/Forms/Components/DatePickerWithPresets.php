<?php

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * DatePicker non-native dengan tombol preset "+N hari" (dan opsional "+N bulan") di sisi kiri panel kalender.
 *
 * Tombol mengisi tanggal = tanggal dasar + N hari. Tanggal dasar diambil dari field lain di form
 * yang sama (presetRelativeTo), atau hari ini bila field itu kosong / tidak diatur. Perhitungan
 * terjadi di browser memakai objek dayjs milik komponen kalender Filament, lalu disimpan lewat
 * selectDate() bawaan, sehingga input, kalender, minDate/maxDate, dan state Livewire tetap sinkron.
 *
 * Markup Filament tidak disalin: HTML bawaan dirender dulu, lalu panel preset disisipkan setelah
 * tag pembuka panel kalender. Bila markup Filament berubah saat upgrade dan penanda tidak
 * ditemukan, field tetap tampil normal tanpa preset (dicek terhadap Filament v5.9.0).
 */
class DatePickerWithPresets extends DatePicker
{
    private const PANEL_PATTERN = '/class="fi-fo-date-time-picker-panel"(\s*)>/';

    /** @var array<int, int>|Closure */
    protected array|Closure $presetDays = [3, 7, 14, 30];

    /** @var array<int, int>|Closure */
    protected array|Closure $presetMonths = [];

    protected string|Closure|null $presetRelativeTo = null;

    protected string|Closure|null $presetRelativeToLabel = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false);
    }

    /**
     * @param  array<int, int>|Closure  $days
     */
    public function presetDays(array|Closure $days): static
    {
        $this->presetDays = $days;

        return $this;
    }

    /**
     * Tombol "+N bulan", tampil setelah tombol hari. Kosong = tanpa tombol bulan.
     *
     * @param  array<int, int>|Closure  $months
     */
    public function presetMonths(array|Closure $months): static
    {
        $this->presetMonths = $months;

        return $this;
    }

    /**
     * @return array<int, int>
     */
    public function getPresetMonths(): array
    {
        return array_values(array_filter(
            array_map('intval', (array) $this->evaluate($this->presetMonths)),
            fn (int $months): bool => $months > 0,
        ));
    }

    /**
     * Nama field dasar di form yang sama (mis. "transaction_date"). Null = selalu dari hari ini.
     */
    public function presetRelativeTo(string|Closure|null $field, string|Closure|null $label = null): static
    {
        $this->presetRelativeTo = $field;
        $this->presetRelativeToLabel = $label;

        return $this;
    }

    /**
     * @return array<int, int>
     */
    public function getPresetDays(): array
    {
        return array_values(array_filter(
            array_map('intval', (array) $this->evaluate($this->presetDays)),
            fn (int $days): bool => $days > 0,
        ));
    }

    public function getPresetRelativeToStatePath(): ?string
    {
        $field = $this->evaluate($this->presetRelativeTo);

        if (blank($field)) {
            return null;
        }

        $statePath = $this->getStatePath();

        return Str::contains($statePath, '.')
            ? Str::beforeLast($statePath, '.').'.'.$field
            : $field;
    }

    public function toEmbeddedHtml(): string
    {
        $html = parent::toEmbeddedHtml();
        $presets = [
            ...array_map(fn (int $count): array => [$count, 'day'], $this->getPresetDays()),
            ...array_map(fn (int $count): array => [$count, 'month'], $this->getPresetMonths()),
        ];

        if ($presets === [] || $this->isDisabled() || $this->isReadOnly()) {
            return $html;
        }

        if (preg_match_all(self::PANEL_PATTERN, $html) !== 1) {
            return $html;
        }

        $presetsHtml = $this->presetsHtml($presets);

        return preg_replace_callback(
            self::PANEL_PATTERN,
            fn (array $match): string => 'class="fi-fo-date-time-picker-panel sanitra-date-presets-panel"'.$match[1].'>'.$presetsHtml,
            $html,
            1,
        ) ?? $html;
    }

    /**
     * @param  list<array{int, 'day'|'month'}>  $presets
     */
    private function presetsHtml(array $presets): string
    {
        $basePath = $this->getPresetRelativeToStatePath();
        $baseLabel = $this->evaluate($this->presetRelativeToLabel);
        $caption = $basePath === null
            ? 'Dari hari ini'
            : 'Dari '.($baseLabel ?: 'tanggal dasar');
        $title = $basePath === null
            ? 'Dihitung dari hari ini'
            : 'Dihitung dari '.($baseLabel ?: 'tanggal dasar').'; hari ini bila masih kosong';

        $buttons = '';
        foreach ($presets as [$count, $unit]) {
            $buttons .= sprintf(
                '<button type="button" class="sanitra-date-preset" title="%s" x-on:click="%s">%d %s</button>',
                e($title),
                e($this->presetClickExpression($count, $unit, $basePath)),
                $count,
                $unit === 'month' ? 'bulan' : 'hari',
            );
        }

        return sprintf(
            '<div class="sanitra-date-presets" role="group" aria-label="Pilih cepat"><span class="sanitra-date-presets-caption">%s</span>%s</div>',
            e($caption),
            $buttons,
        );
    }

    /**
     * Ekspresi Alpine yang dievaluasi di scope dateTimePickerFormComponent Filament
     * (focusedDate, selectDate, getMaxDate, isOpen, togglePanelVisibility). Hasil yang melewati maxDate
     * dipotong ke maxDate, karena selectDate() menolak tanggal di luar batas tanpa pesan. Tanggal dirakit dari komponen
     * Y-m-d lokal, bukan toISOString(), agar tidak bergeser hari karena zona waktu.
     */
    private function presetClickExpression(int $count, string $unit, ?string $basePath): string
    {
        $base = $basePath === null
            ? "''"
            : 'String($wire.get('.Js::from($basePath).") ?? '').slice(0, 10)";

        return <<<JS
            const base = {$base};
            const now = new Date();
            const [year, month, day] = /^\d{4}-\d{2}-\d{2}$/.test(base)
                ? base.split('-').map(Number)
                : [now.getFullYear(), now.getMonth() + 1, now.getDate()];
            let target = focusedDate.date(1).year(year).month(month - 1).date(day).add({$count}, '{$unit}');
            const max = getMaxDate();
            if (max && target.isAfter(max, 'day')) {
                target = target.date(1).year(max.year()).month(max.month()).date(max.date());
            }
            focusedDate = target;
            selectDate();
            if (isOpen()) { togglePanelVisibility(); }
            JS;
    }
}
