<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['date', 'amount', 'category', 'description', 'created_by'])]
class Income extends Model
{
    use SoftDeletes;

    /** Kategori pemasukan manual (ERD §2.14). */
    public const CATEGORIES = ['Modal', 'Suntik Modal', 'Lainnya'];

    protected static function booted(): void
    {
        static::creating(function (Income $income) {
            $income->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
