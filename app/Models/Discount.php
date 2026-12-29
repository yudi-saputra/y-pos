<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['name', 'type', 'value', 'is_active'])]
class Discount extends Model
{
    use SoftDeletes;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_NOMINAL = 'nominal';

    protected static function booted(): void
    {
        static::creating(function (Discount $discount) {
            $discount->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Diskon yang boleh dipilih kasir saat checkout. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isPercent(): bool
    {
        return $this->type === self::TYPE_PERCENT;
    }

    /** Label nilai untuk kartu: "20%" atau "Rp5.000". */
    public function valueLabel(): string
    {
        return $this->isPercent()
            ? rtrim(rtrim(number_format((float) $this->value, 2, ',', '.'), '0'), ',').'%'
            : 'Rp'.number_format((float) $this->value, 0, ',', '.');
    }

    /** Besar potongan untuk subtotal tertentu. */
    public function calculate(float $subtotal): float
    {
        $amount = $this->isPercent()
            ? $subtotal * (float) $this->value / 100
            : (float) $this->value;

        return round(min($amount, $subtotal), 2);
    }
}
