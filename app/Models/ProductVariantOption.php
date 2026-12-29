<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['variant_id', 'label', 'price', 'cost_price', 'stock', 'expired_at', 'is_active'])]
class ProductVariantOption extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (ProductVariantOption $option) {
            $option->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock' => 'integer',
            'expired_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
