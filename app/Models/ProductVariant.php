<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['product_id', 'name', 'is_required', 'allow_multiple', 'price_mode'])]
class ProductVariant extends Model
{
    use SoftDeletes;

    public const PRICE_MODE_ADD = 'add';

    public const PRICE_MODE_REPLACE = 'replace';

    protected static function booted(): void
    {
        static::creating(function (ProductVariant $variant) {
            $variant->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'allow_multiple' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductVariantOption::class, 'variant_id');
    }
}
