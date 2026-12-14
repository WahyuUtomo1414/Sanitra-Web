<?php

namespace App\Services\Project\SCurve;

/**
 * Menggambar Kurva S sebagai SVG untuk PDF (DomPDF tidak menjalankan JavaScript).
 * Diuji di DomPDF 3.1.6: polyline, stroke-dasharray, fill-opacity, dan text-anchor ter-render.
 */
class SCurveSvgRenderer
{
    private const WIDTH = 1000;

    private const HEIGHT = 320;

    private const PAD_LEFT = 48;

    private const PAD_RIGHT = 16;

    private const PAD_TOP = 16;

    private const PAD_BOTTOM = 40;

    /** `$showIssues` = false untuk Portal Client: periode kendala adalah catatan internal. */
    public function render(SCurveResult $result, bool $showIssues = true): string
    {
        $weeks = $result->weeks;
        $count = count($weeks);
        $plotWidth = self::WIDTH - self::PAD_LEFT - self::PAD_RIGHT;
        $plotHeight = self::HEIGHT - self::PAD_TOP - self::PAD_BOTTOM;
        $slot = $count > 0 ? $plotWidth / $count : $plotWidth;

        $x = fn (int $index): float => round(self::PAD_LEFT + $slot * $index + $slot / 2, 1);
        $y = fn (float $value): float => round(self::PAD_TOP + $plotHeight - $plotHeight * max(0, min(100, $value)) / 100, 1);

        $svg = [sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d">', self::WIDTH, self::HEIGHT)];

        foreach ($weeks as $index => $week) {
            if ($showIssues && $week->hasIssue) {
                $svg[] = sprintf('<rect x="%.1f" y="%d" width="%.1f" height="%d" fill="#f59e0b" fill-opacity="0.15"/>',
                    self::PAD_LEFT + $slot * $index, self::PAD_TOP, $slot, $plotHeight);
            }
        }

        foreach ([0, 25, 50, 75, 100] as $grid) {
            $svg[] = sprintf('<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" stroke="#e5e7eb" stroke-width="1"/>',
                self::PAD_LEFT, $y($grid), self::WIDTH - self::PAD_RIGHT, $y($grid));
            $svg[] = sprintf('<text x="%d" y="%.1f" font-size="11" text-anchor="end" fill="#6b7280">%d%%</text>',
                self::PAD_LEFT - 6, $y($grid) + 4, $grid);
        }

        $labelEvery = max(1, (int) ceil($count / 26));
        foreach ($weeks as $index => $week) {
            if ($index % $labelEvery === 0 || $week->isCurrent) {
                $svg[] = sprintf('<text x="%.1f" y="%d" font-size="10" text-anchor="middle" fill="%s">%s</text>',
                    $x($index), self::HEIGHT - self::PAD_BOTTOM + 16, $week->isCurrent ? '#111827' : '#6b7280',
                    e($week->label().($week->isCurrent ? ' (kini)' : '')));
            }
        }

        $planned = [];
        $actual = [];
        foreach ($weeks as $index => $week) {
            $planned[] = $x($index).','.$y($week->plannedCumulative);
            if ($week->actualCumulative !== null) {
                $actual[] = $x($index).','.$y($week->actualCumulative);
            }
        }

        if ($planned !== []) {
            $svg[] = '<polyline points="'.implode(' ', $planned).'" fill="none" stroke="#475569" stroke-width="2" stroke-dasharray="6,4"/>';
        }
        if (count($actual) > 1) {
            $svg[] = '<polyline points="'.implode(' ', $actual).'" fill="none" stroke="#16a34a" stroke-width="2.5"/>';
        }
        foreach ($actual as $point) {
            [$pointX, $pointY] = explode(',', $point);
            $svg[] = sprintf('<circle cx="%s" cy="%s" r="2.5" fill="#16a34a"/>', $pointX, $pointY);
        }

        $legendY = self::HEIGHT - 8;
        $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#475569" stroke-width="2" stroke-dasharray="6,4"/>', self::PAD_LEFT, $legendY - 4, self::PAD_LEFT + 24, $legendY - 4);
        $svg[] = sprintf('<text x="%d" y="%d" font-size="10" fill="#374151">Rencana</text>', self::PAD_LEFT + 30, $legendY);
        $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#16a34a" stroke-width="2.5"/>', self::PAD_LEFT + 100, $legendY - 4, self::PAD_LEFT + 124, $legendY - 4);
        $svg[] = sprintf('<text x="%d" y="%d" font-size="10" fill="#374151">Realisasi</text>', self::PAD_LEFT + 130, $legendY);
        if ($showIssues) {
            $svg[] = sprintf('<rect x="%d" y="%d" width="16" height="10" fill="#f59e0b" fill-opacity="0.3"/>', self::PAD_LEFT + 210, $legendY - 9);
            $svg[] = sprintf('<text x="%d" y="%d" font-size="10" fill="#374151">Periode kendala</text>', self::PAD_LEFT + 232, $legendY);
        }

        $svg[] = '</svg>';

        return implode('', $svg);
    }

    /** Data URI untuk tag img di template PDF. */
    public function dataUri(SCurveResult $result, bool $showIssues = true): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->render($result, $showIssues));
    }
}
