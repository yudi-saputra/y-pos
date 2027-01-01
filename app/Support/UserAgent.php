<?php

namespace App\Support;

/** Baca jenis perangkat, sistem, dan browser dari User-Agent. Cukup untuk daftar perangkat. */
class UserAgent
{
    /**
     * @return array{device_type: string, os: string, browser: string}
     */
    public static function parse(string $ua, bool $touch = false): array
    {
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') => 'iOS',
            // iPadOS menyamar sebagai Mac; layar sentuh membedakannya.
            str_contains($ua, 'iPad'), str_contains($ua, 'Macintosh') && $touch => 'iPadOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Tidak dikenal',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg') => 'Edge',
            str_contains($ua, 'OPR') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox'), str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome'), str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Tidak dikenal',
        };

        $type = match (true) {
            $os === 'iPadOS', $os === 'Android' && ! str_contains($ua, 'Mobile') => 'Tablet',
            $os === 'iOS', $os === 'Android' => 'HP',
            default => 'Komputer',
        };

        return ['device_type' => $type, 'os' => $os, 'browser' => $browser];
    }
}
