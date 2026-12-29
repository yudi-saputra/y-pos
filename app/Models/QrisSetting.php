<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan QRIS — satu baris untuk satu toko (pola singleton).
 */
#[Fillable(['merchant_name', 'image_path', 'is_active'])]
class QrisSetting extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], ['is_active' => false]);
    }
}
