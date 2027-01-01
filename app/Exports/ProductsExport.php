<?php

namespace App\Exports;

use App\Models\Product;
use App\Support\ExcelSafe;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Daftar produk. Satu baris per produk; produk bervarian satu baris per opsi
 * (kolom produk diulang). Susunannya sama dengan yang dibaca import.
 */
class ProductsExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public const HEADINGS = [
        'Nama Produk', 'Kategori', 'Harga Jual', 'Harga Modal', 'Satuan', 'Stok', 'Stok Minimum',
        'Deskripsi', 'Aktif', 'Nama Varian', 'Opsi Varian', 'Tipe Harga', 'Harga Opsi',
    ];

    public const UNLIMITED = 'Tak Terbatas';

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $rows = [];

        $products = Product::query()->with(['category:id,name', 'variants.options'])->orderBy('name')->get();

        foreach ($products as $product) {
            $base = fn (mixed $cost, mixed $stock): array => [
                $product->name,
                $product->category?->name,
                (float) $product->price,
                $cost === null ? null : (float) $cost,
                $product->unit,
                $product->manage_stock ? (int) $stock : self::UNLIMITED,
                $product->manage_stock ? (int) $product->min_stock : null,
                $product->description,
                $product->is_active ? 'Ya' : 'Tidak',
            ];

            if ($product->variants->isEmpty()) {
                $rows[] = ExcelSafe::row([...$base($product->cost_price, $product->stock), null, null, null, null]);

                continue;
            }

            foreach ($product->variants as $variant) {
                foreach ($variant->options as $option) {
                    $rows[] = ExcelSafe::row([
                        ...$base($option->cost_price ?? $product->cost_price, $option->stock),
                        $variant->name,
                        $option->label,
                        $variant->price_mode === 'add' ? 'Tambah' : 'Ganti',
                        (float) $option->price,
                    ]);
                }
            }
        }

        return $rows;
    }
}
