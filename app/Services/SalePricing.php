<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;

/**
 * Pembanding harga kiriman client dengan master data.
 *
 * Rumus harga sama dengan pemilih varian di `pos-cart-ui.js`: opsi `replace`
 * mengganti harga produk, opsi `add` menambahkannya.
 */
class SalePricing
{
    /**
     * Harga & modal satuan menurut master saat ini.
     *
     * @param  array<int, mixed>  $optionKeys  uuid atau id opsi varian
     * @return array{price: float, cost: float|null}
     */
    public function unit(Product $product, array $optionKeys): array
    {
        $price = (float) $product->price;
        $cost = $product->cost_price !== null ? (float) $product->cost_price : null;
        $addPrice = 0.0;
        $addCost = 0.0;
        $replaced = false;

        foreach ($optionKeys as $key) {
            $option = ProductVariantOption::withTrashed()
                ->where(is_numeric($key) ? 'id' : 'uuid', $key)
                ->with(['variant' => fn ($query) => $query->withTrashed()])
                ->first();

            if (! $option || $option->variant?->product_id !== $product->id) {
                continue;
            }

            if ($option->variant->price_mode === ProductVariant::PRICE_MODE_ADD) {
                $addPrice += (float) $option->price;
                $addCost += (float) $option->cost_price;
            } elseif (! $replaced) {
                $replaced = true;
                $price = $option->price !== null ? (float) $option->price : $price;
                $cost = $option->cost_price !== null ? (float) $option->cost_price : $cost;
            }
        }

        return [
            'price' => round($price + $addPrice, 2),
            'cost' => $cost !== null ? round($cost + $addCost, 2) : null,
        ];
    }

    /**
     * Potongan terbesar yang bisa dihasilkan satu diskon master. Diskon nonaktif/terhapus
     * ikut dihitung karena bisa saja masih aktif saat transaksi offline terjadi.
     */
    public function maxDiscount(float $amount): float
    {
        return (float) Discount::withTrashed()->get()->max(fn (Discount $discount) => $discount->calculate($amount));
    }
}
