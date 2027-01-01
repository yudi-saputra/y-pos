<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'address', 'phone', 'email', 'tax_rate', 'logo_path', 'theme'])]
class BusinessSetting extends Model
{
    /** Tema warna. Nilai di sini harus sama dengan token di resources/css/app.css. */
    public const THEMES = [
        'blue' => ['label' => 'Biru', 'color' => '#1D4ED8', 'meta' => '#2563EB', 'soft' => '#EFF6FF'],
        'maroon' => ['label' => 'Maroon', 'color' => '#800020', 'meta' => '#800020', 'soft' => '#FDF2F4'],
    ];

    /** Tema toko yang sedang dipakai (satu instalasi = satu toko). */
    public static function themeKey(): string
    {
        $theme = self::query()->value('theme');

        return array_key_exists($theme ?? '', self::THEMES) ? $theme : 'blue';
    }

    /** Logo, favicon, dan ikon aplikasi sesuai tema. Biru memakai berkas bawaan. */
    public static function iconUrl(string $file, ?string $theme = null): string
    {
        $theme ??= self::themeKey();

        if ($theme === 'blue') {
            return asset($file === 'favicon.ico' ? $file : "icons/{$file}");
        }

        return asset("icons/{$theme}/{$file}");
    }

    public static function manifestUrl(?string $theme = null): string
    {
        $theme ??= self::themeKey();

        return asset($theme === 'blue' ? 'manifest.json' : "manifest-{$theme}.json");
    }

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'tax_rate' => 'decimal:2',
    ];
}
