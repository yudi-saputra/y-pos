<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uuid', 'transaction_id', 'product_id', 'variant_id', 'variant_option_ids',
    'product_name', 'variant_label', 'notes', 'price', 'cost_price', 'qty',
    'discount_amount', 'subtotal',
])]
class TransactionItem extends Model
{
    /** ERD §2.10 — hanya punya created_at. */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'variant_option_ids' => 'array',
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'qty' => 'integer',
            'discount_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
