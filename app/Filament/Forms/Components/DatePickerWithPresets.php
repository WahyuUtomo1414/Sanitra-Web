<?php

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * DatePicker non-native dengan tombol preset "+N hari" di sisi kiri panel kalender.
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
        $days = $this->getPresetDays();

        if ($days === [] || $this->isDisabled() || $this->isReadOnly()) {
            return $html;
        }

        if (preg_match_all(self::PANEL_PATTERN, $html) !== 1) {
            return $html;
        }

        $presets = $this->presetsHtml($days);

        return preg_replace_callback(
            self::PANEL_PATTERN,
            fn (array $match): string => 'class="fi-fo-date-time-picker-panel sanitra-date-presets-panel"'.$match[1].'>'.$presets,
            $html,
            1,
        ) ?? $html;
    }

    /**
     * @param  array<int, int>  $days
     */
    private function presetsHtml(array $days): string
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
        foreach ($days as $count) {
            $buttons .= sprintf(
                '<button type="button" class="sanitra-date-preset" title="%s" x-on:click="%s">%d hari</button>',
                e($title),
                e($this->presetClickExpression($count, $basePath)),
                $count,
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
     * (focusedDate, selectDate, isOpen, togglePanelVisibility). Tanggal dirakit dari komponen
     * Y-m-d lokal, bukan toISOString(), agar tidak bergeser hari karena zona waktu.
     */
    private function presetClickExpression(int $days, ?string $basePath): string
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
            focusedDate = focusedDate.date(1).year(year).month(month - 1).date(day).add({$days}, 'day');
            selectDate();
            if (isOpen()) { togglePanelVisibility(); }
            JS;
    }
}
