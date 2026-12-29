<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['uuid', 'device_id', 'kasir_id', 'label', 'items_json', 'discount_id', 'subtotal', 'total'])]
class HeldCart extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (HeldCart $cart) {
            $cart->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'items_json' => 'array',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }
}
