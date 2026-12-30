<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\HeldCart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\Receivable;
use App\Models\SyncLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Mesin sinkronisasi offline-first (docs/04-ARCHITECTURE.md §3).
 *
 * Push: idempotent per uuid. Transaksi = ON CONFLICT (uuid) DO NOTHING,
 * master data = upsert last-write-wins.
 * Pull: delta berdasarkan `updated_at` > since.
 */
class SyncService
{
    public function __construct(private readonly StockService $stock, private readonly SalePricing $pricing) {}

    /**
     * Terapkan batch operasi outbox.
     *
     * @param  array<int, array<string, mixed>>  $operations
     * @return array<int, array<string, mixed>>
     */
    public function push(array $operations, User $user, string $deviceId): array
    {
        $results = [];

        foreach ($operations as $operation) {
            $opUuid = $operation['uuid'] ?? null;

            try {
                // Idempotency: operasi yang sudah berhasil tidak diproses dua kali.
                // Yang gagal tetap diproses ulang, kalau tidak retry dari client percuma.
                $existing = $opUuid ? SyncLog::where('uuid', $opUuid)->first() : null;

                if ($existing && $existing->status !== SyncLog::STATUS_FAILED) {
                    $results[] = ['uuid' => $opUuid, 'status' => $existing->status];

                    continue;
                }

                $this->applyOperation($operation, $user, $deviceId);

                $this->writeLog($operation, $user, $deviceId, SyncLog::STATUS_APPLIED);

                $results[] = ['uuid' => $opUuid, 'status' => 'applied'];
            } catch (\Throwable $e) {
                // RuntimeException kita lempar sendiri dengan pesan Indonesia yang aman
                // ditampilkan ke client. Exception lain (DB, dsb) bisa bocorkan detail
                // internal — log server-side saja, balas pesan generik ke client.
                $clientMessage = $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan internal saat memproses operasi.';

                if (! $e instanceof \RuntimeException) {
                    report($e);
                }

                $results[] = ['uuid' => $opUuid, 'status' => 'failed', 'error' => $clientMessage];

                if ($opUuid) {
                    $this->writeLog($operation, $user, $deviceId, SyncLog::STATUS_FAILED, $e->getMessage());
                }
            }
        }

        return $results;
    }

    /** Satu baris log per uuid operasi; percobaan ulang menimpa hasil sebelumnya. */
    private function writeLog(array $operation, User $user, string $deviceId, string $status, ?string $error = null): void
    {
        SyncLog::updateOrCreate(['uuid' => $operation['uuid'] ?? null], [
            'device_id' => $deviceId,
            'user_id' => $user->id,
            'entity' => $operation['entity'] ?? null,
            'entity_uuid' => $this->uuidOrNull($operation['entity_uuid'] ?? null),
            'action' => $operation['action'] ?? 'create',
            'payload' => $operation['payload'] ?? [],
            'status' => $status,
            'error' => $error,
            'applied_at' => $status === SyncLog::STATUS_APPLIED ? now() : null,
        ]);
    }

    /**
     * Delta data setelah `since` untuk device.
     *
     * @return array<string, mixed>
     */
    public function pull(User $user, ?string $since): array
    {
        // Kolom timestamp tanpa zona waktu → samakan dulu ke zona aplikasi.
        $sinceDate = $since ? Carbon::parse($since)->setTimezone(config('app.timezone')) : null;

        $delta = function ($query) use ($sinceDate) {
            return $query->when($sinceDate, fn ($q) => $q->where('updated_at', '>', $sinceDate));
        };

        // Modal (HPP) hanya untuk owner; server mengisinya sendiri saat transaksi masuk.
        $cost = fn ($value) => $value !== null && $user->isOwner() ? (float) $value : null;

        return [
            'server_time' => now()->toIso8601String(),
            'categories' => $delta(Category::withTrashed())->get()->map(fn (Category $c) => [
                'uuid' => $c->uuid, 'name' => $c->name, 'icon' => $c->icon,
                'priority' => $c->priority, 'is_visible' => $c->is_visible,
                'updated_at' => $c->updated_at?->toIso8601String(), 'deleted_at' => $c->deleted_at?->toIso8601String(),
            ])->all(),
            'products' => $delta(Product::withTrashed()->with('category:id,uuid'))->get()->map(fn (Product $p) => [
                'id' => $p->id,
                'uuid' => $p->uuid, 'name' => $p->name, 'category_uuid' => $p->category?->uuid,
                'price' => (float) $p->price, 'cost_price' => $cost($p->cost_price),
                'manage_stock' => $p->manage_stock,
                'stock' => $p->stock, 'min_stock' => $p->min_stock, 'unit' => $p->unit,
                'is_active' => $p->is_active, 'is_priority' => $p->is_priority, 'image_path' => $p->image_path,
                'updated_at' => $p->updated_at?->toIso8601String(),
                'deleted_at' => $p->deleted_at?->toIso8601String(),
            ])->all(),
            'product_variants' => $delta(ProductVariant::withTrashed()->with('product:id,uuid'))->get()->map(fn (ProductVariant $v) => [
                'uuid' => $v->uuid, 'product_uuid' => $v->product?->uuid, 'name' => $v->name,
                'is_required' => $v->is_required, 'allow_multiple' => $v->allow_multiple,
                'price_mode' => $v->price_mode, 'updated_at' => $v->updated_at?->toIso8601String(),
                'deleted_at' => $v->deleted_at?->toIso8601String(),
            ])->all(),
            'variant_options' => $delta(ProductVariantOption::withTrashed()->with('variant:id,uuid'))->get()->map(fn (ProductVariantOption $o) => [
                'uuid' => $o->uuid, 'variant_uuid' => $o->variant?->uuid, 'label' => $o->label,
                'price' => $o->price !== null ? (float) $o->price : null,
                'cost_price' => $cost($o->cost_price),
                'stock' => $o->stock, 'expired_at' => $o->expired_at?->format('Y-m-d'),
                'is_active' => $o->is_active, 'updated_at' => $o->updated_at?->toIso8601String(),
                'deleted_at' => $o->deleted_at?->toIso8601String(),
            ])->all(),
            'discounts' => $delta(Discount::withTrashed())->get()->map(fn (Discount $d) => [
                'uuid' => $d->uuid, 'name' => $d->name, 'type' => $d->type,
                'value' => (float) $d->value, 'is_active' => $d->is_active,
                'updated_at' => $d->updated_at?->toIso8601String(), 'deleted_at' => $d->deleted_at?->toIso8601String(),
            ])->all(),
            'customers' => $delta(Customer::withTrashed())->get()->map(fn (Customer $c) => [
                'uuid' => $c->uuid, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email,
                'address' => $c->address, 'city' => $c->city, 'type' => $c->type,
                'is_active' => $c->is_active, 'updated_at' => $c->updated_at?->toIso8601String(),
                'deleted_at' => $c->deleted_at?->toIso8601String(),
            ])->all(),
            'receivables' => $delta(Receivable::withTrashed()->with('customer:id,uuid'))->get()->map(fn (Receivable $r) => [
                'uuid' => $r->uuid, 'transaction_id' => $r->transaction_id,
                'customer_uuid' => $r->customer?->uuid, 'customer_name' => $r->customer_name,
                'total_amount' => (float) $r->total_amount, 'paid_amount' => (float) $r->paid_amount,
                'remaining' => (float) $r->remaining, 'status' => $r->status,
                'due_date' => $r->due_date?->format('Y-m-d'),
                'updated_at' => $r->updated_at?->toIso8601String(),
                'deleted_at' => $r->deleted_at?->toIso8601String(),
            ])->all(),
            'transactions' => $this->pullTransactions($user, $sinceDate),
        ];
    }

    /**
     * Transaksi milik user; untuk kasir hanya transaksinya sendiri (API spec §2).
     *
     * @return array<int, array<string, mixed>>
     */
    private function pullTransactions(User $user, ?Carbon $sinceDate): array
    {
        return Transaction::query()
            ->with(['items', 'customer:id,uuid,name', 'receivable:id,transaction_id,due_date'])
            ->when($sinceDate, fn ($q) => $q->where('updated_at', '>', $sinceDate))
            ->when($user->isKasir(), fn ($q) => $q->where('kasir_id', $user->id))
            ->get()
            ->map(fn (Transaction $t) => [
                'uuid' => $t->uuid,
                'invoice_no' => $t->invoice_no,
                'kasir_id' => $t->kasir_id,
                'customer_uuid' => $t->customer?->uuid,
                'discount_id' => $t->discount_id,
                'discount_value' => (float) $t->discount_value,
                'discount_label' => $t->discount_label,
                'subtotal' => (float) $t->subtotal,
                'total' => (float) $t->total,
                'payment_method' => $t->payment_method,
                'paid_amount' => (float) $t->paid_amount,
                'change_amount' => (float) $t->change_amount,
                'status' => $t->status,
                'notes' => $t->notes,
                'due_date' => $t->receivable?->due_date?->format('Y-m-d'),
                'items' => $t->items->map(fn (TransactionItem $i) => [
                    'uuid' => $i->uuid, 'product_id' => $i->product_id,
                    'product_name' => $i->product_name, 'variant_label' => $i->variant_label,
                    'notes' => $i->notes,
                    'price' => (float) $i->price,
                    'cost_price' => $i->cost_price !== null && $user->isOwner() ? (float) $i->cost_price : null,
                    'qty' => $i->qty, 'discount_amount' => (float) $i->discount_amount,
                    'discount_label' => $i->discount_label,
                    'subtotal' => (float) $i->subtotal,
                ])->all(),
                'created_at' => $t->created_at?->toIso8601String(),
                'updated_at' => $t->updated_at?->toIso8601String(),
            ])->all();
    }

    private function applyOperation(array $operation, User $user, string $deviceId): void
    {
        $entity = $operation['entity'] ?? '';

        // Kasir boleh mendaftarkan pelanggan baru dari Checkout, tanpa bisa mengubah yang sudah ada.
        if ($user->isKasir() && $entity === 'customer' && ($operation['action'] ?? '') === 'create') {
            $this->createCustomerByKasir($operation['payload'] ?? []);

            return;
        }

        // Selain itu kasir hanya boleh mengirim transaksi & hold; master data ditolak (API spec §2).
        if ($user->isKasir() && ! in_array($entity, ['transaction', 'held_cart'], true)) {
            throw new \RuntimeException('Kasir tidak boleh mengubah master data.');
        }

        match ($entity) {
            'transaction' => $this->applyTransaction($operation, $user, $deviceId),
            'held_cart' => $this->applyHeldCart($operation, $user, $deviceId),
            'product' => $this->applyProduct($operation['payload'] ?? []),
            'category' => $this->applyCategory($operation['payload'] ?? []),
            'discount' => $this->applyDiscount($operation['payload'] ?? []),
            'customer' => $this->applyCustomer($operation['payload'] ?? []),
            default => throw new \RuntimeException("Entity tidak dikenal: {$entity}"),
        };
    }

    private function applyTransaction(array $operation, User $user, string $deviceId): void
    {
        $payload = $operation['payload'] ?? [];
        $uuid = $operation['entity_uuid'] ?? $payload['uuid'] ?? null;

        if (! $uuid) {
            throw new \RuntimeException('transaction: entity_uuid wajib ada.');
        }

        // Idempotent: kalau uuid sudah ada, abaikan (bukan duplikat).
        if (Transaction::withTrashed()->where('uuid', $uuid)->exists()) {
            return;
        }

        DB::transaction(function () use ($payload, $uuid, $user, $deviceId) {
            // Transaksi offline dicatat pada waktu jual, bukan waktu sync.
            $soldAt = $this->soldAt($payload['created_at'] ?? null);

            $transaction = (new Transaction)->forceFill(['created_at' => $soldAt, 'uuid' => $uuid,
                'invoice_no' => $payload['invoice_no'] ?? 'INV-'.$deviceId.'-'.now()->format('Ymd').'-'.random_int(1000, 9999),
                'device_id' => $payload['device_id'] ?? $deviceId,
                // Kasir tidak boleh mengaku jadi kasir lain (akuntabilitas transaksi). Owner
                // jarang push transaksi lewat sync, tapi kalau perlu boleh pakai payload.
                'kasir_id' => $user->isKasir() ? $user->id : ($payload['kasir_id'] ?? $user->id),
                'customer_id' => $this->resolveId(Customer::class, $payload['customer_uuid'] ?? null, $payload['customer_id'] ?? null),
                'discount_id' => $this->resolveId(Discount::class, $payload['discount_uuid'] ?? null, $payload['discount_id'] ?? null),
                'discount_value' => $payload['discount_value'] ?? 0,
                'discount_label' => $this->label($payload['discount_label'] ?? null),
                'subtotal' => $payload['subtotal'] ?? 0,
                'total' => $payload['total'] ?? 0,
                'payment_method' => $payload['payment_method'] ?? 'tunai',
                'paid_amount' => $payload['paid_amount'] ?? 0,
                'change_amount' => $payload['change_amount'] ?? 0,
                'status' => $payload['status'] ?? 'lunas',
                'notes' => $payload['notes'] ?? null,
                'synced_at' => now(),
            ]);
            $transaction->save();

            $items = $payload['items'] ?? [];

            if ($items === []) {
                throw new \RuntimeException('transaction: item kosong.');
            }

            $warnings = [];
            $grossSubtotal = 0.0;
            $itemDiscounts = 0.0;

            foreach ($items as $item) {
                $product = Product::withTrashed()
                    ->when(
                        $item['product_uuid'] ?? null,
                        fn ($q, $productUuid) => $q->where('uuid', $productUuid),
                        fn ($q) => $q->whereKey($item['product_id'] ?? 0),
                    )
                    ->first();

                if (! $product) {
                    throw new \RuntimeException('transaction: product tidak ditemukan.');
                }

                // Angka yang mustahil ditolak; harga yang berbeda dari master hanya ditandai.
                $qty = filter_var($item['qty'] ?? 1, FILTER_VALIDATE_INT);
                $price = $item['price'] ?? null;
                $discount = $item['discount_amount'] ?? 0;

                if ($qty === false || $qty < 1 || ! is_numeric($price) || $price < 0
                    || ! is_numeric($discount) || $discount < 0 || $discount > $price * $qty + 0.01) {
                    throw new \RuntimeException('transaction: qty, harga, atau diskon item tidak valid.');
                }

                $price = round((float) $price, 2);
                $discount = round((float) $discount, 2);
                $master = $this->pricing->unit($product, (array) ($item['variant_option_uuids'] ?? $item['variant_option_ids'] ?? []));

                if (abs($price - $master['price']) > 0.01) {
                    $warnings[] = "Harga {$product->name} {$this->rupiah($price)}, harga saat ini {$this->rupiah($master['price'])}.";
                }

                if ($discount > 0 && $discount > $this->pricing->maxDiscount($price * $qty) + 0.01) {
                    $warnings[] = "Diskon item {$product->name} melebihi diskon yang terdaftar.";
                }

                $grossSubtotal += $price * $qty;
                $itemDiscounts += $discount;

                $transaction->items()->make()->forceFill([
                    'created_at' => $soldAt,
                    'uuid' => $item['uuid'] ?? (string) Str::uuid(),
                    'product_id' => $product->id,
                    'variant_id' => $this->resolveId(ProductVariant::class, $item['variant_uuid'] ?? null, $item['variant_id'] ?? null),
                    'variant_option_ids' => $item['variant_option_ids'] ?? null,
                    'product_name' => (string) ($item['product_name'] ?? $product->name),
                    'variant_label' => $item['variant_label'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'price' => $price,
                    // Modal selalu dari server: laporan laba tidak boleh ditentukan client.
                    'cost_price' => $master['cost'],
                    'qty' => $qty,
                    'discount_amount' => $discount,
                    'discount_label' => $discount > 0 ? $this->label($item['discount_label'] ?? null) : null,
                    'subtotal' => round($price * $qty - $discount, 2),
                ])->save();

                $this->reduceStock($item, $product->id, $transaction, $user);
            }

            // `subtotal` = sebelum diskon (ERD §2.9); `discount_value` sudah memuat
            // diskon item + diskon checkout.
            $discountValue = round((float) $transaction->discount_value, 2);

            if ($discountValue < 0 || $discountValue > $grossSubtotal + 0.01) {
                throw new \RuntimeException('transaction: nilai diskon tidak valid.');
            }

            $checkoutDiscount = round($discountValue - $itemDiscounts, 2);

            if ($checkoutDiscount > 0 && $checkoutDiscount > $this->pricing->maxDiscount($grossSubtotal - $itemDiscounts) + 0.01) {
                $warnings[] = 'Diskon transaksi melebihi diskon yang terdaftar.';
            }

            $total = max(0, round($grossSubtotal - $discountValue, 2));
            $totals = ['subtotal' => $grossSubtotal, 'total' => $total];

            if ($transaction->payment_method === Transaction::PAYMENT_TUNAI && isset($payload['paid_amount'])) {
                $paid = (float) $transaction->paid_amount;
                $totals['change_amount'] = max(0, round($paid - $total, 2));

                if ($paid + 0.01 < $total) {
                    $warnings[] = "Uang diterima {$this->rupiah($paid)} kurang dari total {$this->rupiah($total)}.";
                }
            }

            $transaction->update($totals + ['review_note' => $warnings === [] ? null : implode(' ', $warnings)]);

            // Kasbon → buat piutang (belum lunas).
            if (($payload['status'] ?? 'lunas') === Transaction::STATUS_KASBON) {
                $customer = $transaction->customer;

                (new Receivable)->forceFill([
                    'created_at' => $soldAt,
                    'transaction_id' => $transaction->id,
                    'customer_id' => $transaction->customer_id,
                    'customer_name' => $customer?->name,
                    'total_amount' => $transaction->total,
                    'paid_amount' => 0,
                    'remaining' => $transaction->total,
                    'status' => Receivable::STATUS_BELUM_LUNAS,
                    'due_date' => $this->date($payload['due_date'] ?? null),
                ])->save();
            }
        });
    }

    /** Tanggal dari perangkat: hanya YYYY-MM-DD yang benar-benar ada di kalender. */
    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $value
            : null;
    }

    /** Label diskon hanya untuk tampilan struk: teks pendek atau kosong. */
    private function label(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 80) : null;
    }

    private function rupiah(float $value): string
    {
        return 'Rp'.number_format($value, 0, ',', '.');
    }

    /**
     * `created_at` dari client → zona aplikasi. Kosong, tidak valid, atau di masa depan
     * (jam perangkat maju) → pakai waktu server.
     */
    private function soldAt(mixed $value): Carbon
    {
        if (! is_string($value) || $value === '') {
            return Carbon::now();
        }

        try {
            $soldAt = Carbon::parse($value)->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return Carbon::now();
        }

        return $soldAt->gt(Carbon::now()->addMinutes(5)) ? Carbon::now() : $soldAt;
    }

    /**
     * Kurangi stok di server untuk satu item transaksi.
     *
     * ERD §2.4: kolom `products.stock` hanya untuk produk TANPA varian.
     * Produk bervarian → stok di `product_variant_options.stock`, potong tiap opsi terpilih.
     */
    private function reduceStock(array $item, int $productId, Transaction $transaction, User $user): void
    {
        $qty = (int) ($item['qty'] ?? 0);

        if ($qty <= 0) {
            return;
        }

        // withTrashed: produk yang sudah dihapus tetap harus tercatat mutasinya (laporan historis).
        $product = Product::withTrashed()->find($productId);

        // Stok tak terbatas: tidak ada mutasi, termasuk untuk opsi varian.
        if (! $product || ! $product->manage_stock) {
            return;
        }

        $hasVariants = $product->variants()->exists();

        // Opsi varian: payload API memakai `variant_option_uuids`, tapi terima juga id angka.
        $optionKeys = $item['variant_option_uuids'] ?? $item['variant_option_ids'] ?? [];
        $optionKeys = is_array($optionKeys) ? array_values(array_unique($optionKeys)) : [];

        if ($optionKeys !== []) {
            foreach ($optionKeys as $key) {
                $option = ProductVariantOption::query()
                    ->where(is_numeric($key) ? 'id' : 'uuid', is_numeric($key) ? (int) $key : $key)
                    ->with('variant:id,product_id')
                    ->first();

                // Pastikan opsi benar milik produk ini (jangan potong stok produk lain).
                if (! $option || $option->variant?->product_id !== $product->id) {
                    continue;
                }

                $this->stock->sellOption(
                    $option,
                    $product,
                    $qty,
                    $user->id,
                    'transaction',
                    $transaction->id,
                    'Penjualan '.$transaction->invoice_no,
                );
            }

            return;
        }

        // Produk bervarian tanpa opsi terpilih → stoknya di opsi, jangan sentuh produk induk.
        if ($hasVariants) {
            return;
        }

        $this->stock->sell(
            $product,
            $qty,
            $user->id,
            'transaction',
            $transaction->id,
            'Penjualan '.$transaction->invoice_no,
        );
    }

    private function applyHeldCart(array $operation, User $user, string $deviceId): void
    {
        $payload = $operation['payload'] ?? [];
        $uuid = $operation['entity_uuid'] ?? $payload['uuid'] ?? null;

        if (! $uuid) {
            throw new \RuntimeException('held_cart: entity_uuid wajib ada.');
        }

        if (($operation['action'] ?? 'create') === 'delete') {
            HeldCart::where('uuid', $uuid)->delete();

            return;
        }

        HeldCart::updateOrCreate(['uuid' => $uuid], [
            'device_id' => $payload['device_id'] ?? $deviceId,
            'kasir_id' => $user->isKasir() ? $user->id : ($payload['kasir_id'] ?? $user->id),
            'label' => $payload['label'] ?? null,
            'items_json' => $payload['items'] ?? [],
            'discount_id' => $this->resolveId(Discount::class, $payload['discount_uuid'] ?? null, $payload['discount_id'] ?? null),
            'subtotal' => $payload['subtotal'] ?? 0,
            'total' => $payload['total'] ?? 0,
        ]);
    }

    private function applyProduct(array $payload): void
    {
        $this->upsertMaster(Product::class, $payload['uuid'] ?? null, [
            'name' => $payload['name'],
            'category_id' => $this->resolveId(Category::class, $payload['category_uuid'] ?? null, $payload['category_id'] ?? null),
            'price' => $payload['price'],
            'cost_price' => $payload['cost_price'] ?? null,
            'unit' => $payload['unit'] ?? 'pcs',
            'manage_stock' => $payload['manage_stock'] ?? true,
            'stock' => $payload['stock'] ?? 0,
            'min_stock' => $payload['min_stock'] ?? 0,
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }

    private function applyCategory(array $payload): void
    {
        $this->upsertMaster(Category::class, $payload['uuid'] ?? null, [
            'name' => $payload['name'],
            'icon' => $payload['icon'] ?? null,
            'priority' => $payload['priority'] ?? 0,
            'is_visible' => $payload['is_visible'] ?? true,
        ]);
    }

    private function applyDiscount(array $payload): void
    {
        $this->upsertMaster(Discount::class, $payload['uuid'] ?? null, [
            'name' => $payload['name'],
            'type' => $payload['type'] ?? 'percent',
            'value' => $payload['value'],
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }

    /**
     * Pendaftaran cepat oleh kasir: hanya nama & no. HP, dan hanya membuat baru.
     * uuid yang sudah ada diabaikan agar kirim ulang tetap aman.
     */
    private function createCustomerByKasir(array $payload): void
    {
        $data = Validator::make($payload, [
            'uuid' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:140'],
            'phone' => ['required', 'string', 'max:32'],
        ])->validate();

        if (Customer::withTrashed()->where('uuid', $data['uuid'])->exists()) {
            return;
        }

        (new Customer)->forceFill($data + ['type' => Customer::TYPE_REGULER, 'is_active' => true])->save();
    }

    private function applyCustomer(array $payload): void
    {
        $this->upsertMaster(Customer::class, $payload['uuid'] ?? null, [
            'name' => $payload['name'],
            'phone' => $payload['phone'] ?? null,
            'email' => $payload['email'] ?? null,
            'address' => $payload['address'] ?? null,
            'city' => $payload['city'] ?? null,
            'type' => $payload['type'] ?? 'reguler',
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }

    /**
     * Upsert master data last-write-wins oleh uuid.
     * `uuid` tidak fillable di model → pakai forceFill saat membuat baris baru.
     *
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $values
     */
    private function upsertMaster(string $model, ?string $uuid, array $values): void
    {
        $record = $uuid ? $model::where('uuid', $uuid)->first() : null;

        if ($record) {
            $record->update($values);

            return;
        }

        (new $model)->forceFill(array_merge($values, ['uuid' => $uuid]))->save();
    }

    /**
     * Cari id dari uuid (dan sebaliknya) tanpa melempar kalau tidak ada.
     */
    private function resolveId(string $model, ?string $uuid, mixed $id = null): ?int
    {
        if ($uuid) {
            return $model::where('uuid', $uuid)->value('id');
        }

        return $id !== null ? (int) $id : null;
    }

    private function uuidOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
