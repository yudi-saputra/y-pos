<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['product_id', 'variant_id', 'variant_option_id', 'type', 'qty', 'stock_after', 'reference_type', 'reference_id', 'note', 'created_by'])]
class StockMovement extends Model
{
    /** ERD §2.15 — hanya punya created_at (tanpa updated_at). */
    public const UPDATED_AT = null;

    public const TYPE_SALE = 'sale';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_RESTOCK = 'restock';

    public const TYPE_RETURN = 'return';

    public const TYPE_LABELS = [
        self::TYPE_SALE => 'Penjualan',
        self::TYPE_ADJUSTMENT => 'Penyesuaian',
        self::TYPE_RESTOCK => 'Restok',
        self::TYPE_RETURN => 'Retur',
    ];

    protected static function booted(): void
    {
        static::creating(function (StockMovement $movement) {
            $movement->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'stock_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }
}
