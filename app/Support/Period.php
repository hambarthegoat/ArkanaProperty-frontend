<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Date-range filter shared by the marketing and management dashboards.
 * The query string only carries ?from / ?to (YYYY-MM-DD); the quick
 * presets are links that fill both.
 */
class Period
{
    /**
     * @return array{from: ?string, to: ?string}
     */
    public static function fromRequest(Request $request): array
    {
        return [
            'from' => self::date($request->query('from')),
            'to' => self::date($request->query('to')),
        ];
    }

    /**
     * @return array<string, array{label: string, from: ?string, to: ?string}>
     */
    public static function presets(): array
    {
        $now = now();

        return [
            'semua' => ['label' => 'Semua', 'from' => null, 'to' => null],
            'bulan_ini' => ['label' => 'Bulan Ini', 'from' => $now->copy()->startOfMonth()->toDateString(), 'to' => $now->copy()->endOfMonth()->toDateString()],
            '3_bulan' => ['label' => '3 Bulan', 'from' => $now->copy()->subMonths(2)->startOfMonth()->toDateString(), 'to' => $now->copy()->endOfMonth()->toDateString()],
            'tahun_ini' => ['label' => 'Tahun Ini', 'from' => $now->copy()->startOfYear()->toDateString(), 'to' => $now->copy()->endOfYear()->toDateString()],
        ];
    }

    /**
     * Key of the preset matching the range, or null for a custom range.
     */
    public static function activePreset(array $period): ?string
    {
        foreach (self::presets() as $key => $preset) {
            if ($preset['from'] === $period['from'] && $preset['to'] === $period['to']) {
                return $key;
            }
        }

        return null;
    }

    public static function label(array $period): string
    {
        if (! $period['from'] && ! $period['to']) {
            return 'Semua waktu';
        }

        $fmt = fn (?string $d) => $d ? Carbon::parse($d)->locale('id')->isoFormat('D MMM YYYY') : '…';

        return $fmt($period['from']).' – '.$fmt($period['to']);
    }

    private static function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return rescue(fn () => Carbon::createFromFormat('Y-m-d', $value)->toDateString(), null, false);
    }
}
