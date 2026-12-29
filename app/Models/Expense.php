<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['date', 'amount', 'category', 'description', 'created_by'])]
class Expense extends Model
{
    use SoftDeletes;

    /** Kategori chip pengeluaran (PRD §E). */
    public const CATEGORIES = ['Operasional', 'Gaji', 'Sewa', 'Bahan Baku', 'Listrik', 'Air', 'Lainnya'];

    protected static function booted(): void
    {
        static::creating(function (Expense $expense) {
            $expense->uuid ??= (string) Str::uuid();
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
