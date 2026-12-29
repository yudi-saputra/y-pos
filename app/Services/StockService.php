<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariantOption;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu ubah stok (CLAUDE.md): tulis `stock_movements` + update kolom `stock`.
 * Jangan update `products.stock` langsung dari controller.
 */
class StockService
{
    /**
     * Sesuaikan stok ke nilai absolut. qty = selisih (bisa + atau −).
     * Null jika stok tidak berubah (tidak menulis movement).
     */
    public function adjust(Product $product, int $newStock, ?int $userId = null, ?string $note = null): ?StockMovement
    {
        $delta = $newStock - $product->stock;

        if ($delta === 0) {
            return null;
        }

        return $this->record(
            $product,
            $delta > 0 ? StockMovement::TYPE_RESTOCK : StockMovement::TYPE_ADJUSTMENT,
            $delta,
            $newStock,
            $userId,
            $note,
        );
    }

    /**
     * Tambah stok masuk (restok). qty selalu positif.
     */
    public function restock(Product $product, int $qty, ?int $userId = null, ?string $note = null): StockMovement
    {
        return $this->record($product, StockMovement::TYPE_RESTOCK, $qty, $product->stock + $qty, $userId, $note);
    }

    /**
     * Kurangi stok produk karena penjualan (qty negatif, type `sale`).
     * Tidak menolak kalau stok jadi minus: transaksi sudah terjadi di klien saat offline.
     */
    public function sell(Product $product, int $qty, ?int $userId = null, ?string $referenceType = null, ?int $referenceId = null, ?string $note = null): StockMovement
    {
        $qty = abs($qty);

        return $this->record(
            $product,
            StockMovement::TYPE_SALE,
            -$qty,
            $product->stock - $qty,
            $userId,
            $note,
            referenceType: $referenceType,
            referenceId: $referenceId,
        );
    }

    /**
     * Kurangi stok satu opsi varian karena penjualan (stok per opsi, bukan stok produk).
     */
    public function sellOption(ProductVariantOption $option, Product $product, int $qty, ?int $userId = null, ?string $referenceType = null, ?int $referenceId = null, ?string $note = null): StockMovement
    {
        $qty = abs($qty);

        return DB::transaction(function () use ($option, $product, $qty, $userId, $referenceType, $referenceId, $note) {
            $after = $option->stock - $qty;
            $option->update(['stock' => $after]);

            return $product->stockMovements()->create([
                'variant_id' => $option->variant_id,
                'variant_option_id' => $option->id,
                'type' => StockMovement::TYPE_SALE,
                'qty' => -$qty,
                'stock_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }

    private function record(
        Product $product,
        string $type,
        int $qty,
        int $stockAfter,
        ?int $userId,
        ?string $note,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $qty, $stockAfter, $userId, $note, $referenceType, $referenceId) {
            $product->update(['stock' => $stockAfter]);

            return $product->stockMovements()->create([
                'type' => $type,
                'qty' => $qty,
                'stock_after' => $stockAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }
}
