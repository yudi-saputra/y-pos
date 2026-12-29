<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['name', 'icon', 'priority', 'is_visible'])]
class Category extends Model
{
    use SoftDeletes;

    /** Pilihan ikon kategori (nama disimpan di kolom `icon`). */
    public const ICONS = ['tag', 'dots', 'grid', 'list', 'star', 'heart', 'food', 'coffee', 'cart', 'home', 'bag', 'box'];

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            $category->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Kategori yang tampil di chip layar Kasir. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /** Urutan tampil: prioritas dulu, lalu nama. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('priority')->orderBy('name');
    }
}
