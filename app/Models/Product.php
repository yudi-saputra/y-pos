<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'name', 'description', 'image_path', 'price', 'cost_price', 'unit', 'manage_stock', 'stock', 'min_stock', 'is_priority', 'is_active'])]
class Product extends Model
{
    use SoftDeletes;

    /** Satuan yang umum dipakai (isi kolom `unit`). */
    public const UNITS = ['pcs', 'box', 'pack', 'kg', 'gram', 'liter', 'ml', 'meter', 'pair'];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'manage_stock' => 'boolean',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_priority' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Stok habis (hanya untuk produk yang stoknya dikelola). */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('manage_stock', true)->where('stock', '<=', 0);
    }

    /** Stok menipis: 0 < stok ≤ min_stock. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('manage_stock', true)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'min_stock');
    }

    /** Label stok untuk kartu produk. */
    public function stockStatus(): string
    {
        // Tak terbatas berlaku juga untuk produk bervarian: stok opsinya tidak dipakai.
        if (! $this->manage_stock) {
            return 'unlimited';
        }

        if ($this->relationLoaded('variants') && $this->variants->isNotEmpty()) {
            // Produk bervarian: stok produk induk tidak dipakai (ERD §2.4), pakai total stok opsi.
            $total = $this->variants->sum(fn (ProductVariant $variant) => $variant->options->sum('stock'));

            if ($total <= 0) {
                return 'empty';
            }

            return $total <= $this->min_stock ? 'low' : 'available';
        }

        if ($this->stock <= 0) {
            return 'empty';
        }

        return $this->stock <= $this->min_stock ? 'low' : 'available';
    }

    /** Total stok untuk ditampilkan: produk bervarian = jumlah stok semua opsi. */
    public function displayStock(): int
    {
        if ($this->relationLoaded('variants') && $this->variants->isNotEmpty()) {
            return (int) $this->variants->sum(fn (ProductVariant $variant) => $variant->options->sum('stock'));
        }

        return (int) $this->stock;
    }
}
