<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Filter periode laporan/kas: Hari Ini, Kemarin, Minggu Ini, Minggu Lalu,
 * Bulan Ini, Bulan Lalu, Tahun Ini, atau rentang tanggal kustom (`from`–`to`).
 */
class DateRange
{
    /** @var array<string, string> */
    public const PRESETS = [
        'today' => 'Hari Ini',
        'yesterday' => 'Kemarin',
        'this_week' => 'Minggu Ini',
        'last_week' => 'Minggu Lalu',
        'this_month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
        'this_year' => 'Tahun Ini',
        'custom' => 'Pilih Tanggal',
    ];

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolve(Request $request): array
    {
        $preset = (string) $request->string('period', 'today');
        $now = Carbon::today();

        switch ($preset) {
            case 'yesterday':
                return [$now->copy()->subDay(), $now->copy()->subDay()];
            case 'this_week':
                return [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()];
            case 'last_week':
                return [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()];
            case 'this_month':
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
            case 'last_month':
                return [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()];
            case 'this_year':
                return [$now->copy()->startOfYear(), $now->copy()->endOfYear()];
            case 'custom':
                $from = $request->string('from')->toString();
                $to = $request->string('to')->toString();

                return [
                    $from !== '' ? Carbon::parse($from)->startOfDay() : $now->copy()->startOfMonth(),
                    $to !== '' ? Carbon::parse($to)->endOfDay() : $now->copy()->endOfMonth(),
                ];
            case 'today':
            default:
                return [$now->copy(), $now->copy()];
        }
    }

    public static function label(Request $request): string
    {
        $preset = (string) $request->string('period', 'today');

        if ($preset === 'custom') {
            $from = $request->string('from')->toString();
            $to = $request->string('to')->toString();

            if ($from !== '' && $to !== '') {
                return Carbon::parse($from)->format('d/m/Y').' – '.Carbon::parse($to)->format('d/m/Y');
            }

            return self::PRESETS['custom'];
        }

        return self::PRESETS[$preset] ?? self::PRESETS['today'];
    }
}
