<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'uuid', 'invoice_no', 'device_id', 'kasir_id', 'customer_id', 'discount_id',
    'discount_value', 'subtotal', 'total', 'payment_method', 'paid_amount',
    'change_amount', 'status', 'notes', 'review_note', 'synced_at', 'edited_at',
])]
class Transaction extends Model
{
    use SoftDeletes;

    public const PAYMENT_TUNAI = 'tunai';

    public const PAYMENT_QRIS = 'qris';

    public const PAYMENT_TRANSFER = 'transfer';

    public const PAYMENT_KASBON = 'kasbon';

    public const PAYMENT_LAINNYA = 'lainnya';

    public const STATUS_LUNAS = 'lunas';

    public const STATUS_KASBON = 'kasbon';

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            $transaction->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'synced_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /** Piutang dari transaksi kasbon (menyimpan jatuh tempo). */
    public function receivable(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Receivable::class);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    /**
     * Nomor urut harian dari nomor invoice (`INV-{device}-{YYYYMMDD}-{counter}`).
     * Dipakai struk saat Pengaturan Struk → "No. Urut" aktif (PRD §C).
     * Nol di depan dipertahankan agar sesuai nomor invoice.
     */
    public function sequentialNo(): string
    {
        $parts = explode('-', (string) $this->invoice_no);
        $segment = (string) end($parts);

        return ctype_digit($segment) ? $segment : '-';
    }
}
