<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['name', 'phone', 'email', 'address', 'city', 'birth_date', 'gender', 'type', 'notes', 'is_active'])]
class Customer extends Model
{
    use SoftDeletes;

    public const TYPE_REGULER = 'reguler';

    public const TYPE_VIP = 'vip';

    public const TYPE_GROSIR = 'grosir';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_REGULER => 'Reguler',
        self::TYPE_VIP => 'VIP',
        self::TYPE_GROSIR => 'Grosir',
    ];

    /** @var array<string, string> */
    public const GENDERS = [
        'pria' => 'Pria',
        'wanita' => 'Wanita',
    ];

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            $customer->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** Pelanggan yang boleh dipilih di layar Kasir/Checkout. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
