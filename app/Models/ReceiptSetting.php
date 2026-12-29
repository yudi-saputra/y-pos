<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan struk — satu baris untuk satu toko (pola singleton).
 */
#[Fillable([
    'logo_path', 'header_text', 'footer_text', 'watermark_text',
    'show_tax', 'show_payment_method', 'show_notes', 'sequential_numbering',
    'paper_size',
])]
class ReceiptSetting extends Model
{
    public const PAPER_SIZES = ['58mm', '80mm'];

    protected function casts(): array
    {
        return [
            'show_tax' => 'boolean',
            'show_payment_method' => 'boolean',
            'show_notes' => 'boolean',
            'sequential_numbering' => 'boolean',
        ];
    }

    /** Baris tunggal pengaturan struk; dibuat otomatis kalau belum ada. */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'paper_size' => '58mm',
            'show_payment_method' => true,
            'show_notes' => true,
            'sequential_numbering' => true,
        ]);
    }
}
