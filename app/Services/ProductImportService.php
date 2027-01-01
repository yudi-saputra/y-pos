<?php

namespace App\Services;

use App\Exports\ProductsExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Import produk dari Excel/CSV. Hanya MENAMBAH produk baru: nama yang sudah ada dilewati,
 * supaya harga, modal, dan stok yang sedang dipakai tidak tertimpa diam-diam.
 * Satu produk masuk utuh atau tidak sama sekali.
 */
class ProductImportService
{
    public const MAX_ROWS = 1000;

    public function __construct(private readonly StockService $stock) {}

    /**
     * @param  iterable<int, mixed>  $rows
     * @return array{imported: int, skipped: int, failed: array<int, array{row: int, message: string}>}
     */
    public function import(iterable $rows, int $userId): array
    {
        $groups = [];
        $failed = [];
        $rowNumber = 1; // baris 1 = heading

        foreach ($rows as $row) {
            $rowNumber++;
            $row = $row instanceof Collection ? $row->all() : (array) $row;

            if (count(array_filter($row, fn ($value) => filled($value))) === 0) {
                continue;
            }

            if ($rowNumber > self::MAX_ROWS + 1) {
                $failed[] = ['row' => $rowNumber, 'message' => 'Melebihi batas '.self::MAX_ROWS.' baris. Sisa baris dilewati.'];

                break;
            }

            $data = $this->normalize($row);
            // Baris tanpa nama berdiri sendiri supaya pesan "wajib diisi" menunjuk barisnya.
            $key = $data['name'] === null ? "baris-{$rowNumber}" : mb_strtolower($data['name']);
            $groups[$key][$rowNumber] = $data;
        }

        $existing = Product::query()->pluck('name')->mapWithKeys(fn (string $name) => [mb_strtolower($name) => true]);
        $imported = 0;
        $skipped = 0;

        foreach ($groups as $key => $lines) {
            if ($existing->has($key)) {
                $skipped++;

                continue;
            }

            if ($error = $this->firstError($lines)) {
                $failed[] = $error;

                continue;
            }

            DB::transaction(fn () => $this->create(array_values($lines), $userId));
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'failed' => $failed];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{row: int, message: string}|null
     */
    private function firstError(array $lines): ?array
    {
        $first = true;

        foreach ($lines as $row => $data) {
            $hasVariant = $data['variant'] !== null || $data['option'] !== null;
            $required = $first ? 'required' : 'nullable';

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:160'],
                'category' => [$required, 'string', 'max:80'],
                'price' => [$required, 'numeric', 'min:0', 'max:999999999999.99'],
                'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
                'unit' => ['required', 'in:'.implode(',', Product::UNITS)],
                'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'min_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'description' => ['nullable', 'string', 'max:1000'],
                'variant' => [$hasVariant ? 'required' : 'nullable', 'string', 'max:80'],
                'option' => [$hasVariant ? 'required' : 'nullable', 'string', 'max:80'],
                'option_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            ], [
                'name.required' => 'Nama Produk wajib diisi.',
                'category.required' => 'Kategori wajib diisi.',
                'price.required' => 'Harga Jual wajib diisi.',
                'price.numeric' => 'Harga Jual harus berupa angka.',
                'cost_price.numeric' => 'Harga Modal harus berupa angka.',
                'unit.in' => 'Satuan harus salah satu dari: '.implode(', ', Product::UNITS).'.',
                'stock.integer' => 'Stok harus angka bulat, atau "'.ProductsExport::UNLIMITED.'".',
                'min_stock.integer' => 'Stok Minimum harus angka bulat.',
                'variant.required' => 'Nama Varian wajib diisi kalau ada Opsi Varian.',
                'option.required' => 'Opsi Varian wajib diisi kalau ada Nama Varian.',
                'option_price.numeric' => 'Harga Opsi harus berupa angka.',
                'max' => 'Kolom :attribute terlalu panjang atau terlalu besar.',
                'min' => 'Kolom :attribute tidak boleh negatif.',
            ]);

            if ($validator->fails()) {
                return ['row' => $row, 'message' => $validator->errors()->first()];
            }

            if (! $first && ! $hasVariant) {
                return ['row' => $row, 'message' => 'Nama Produk ganda. Untuk varian, isi Nama Varian dan Opsi Varian di setiap barisnya.'];
            }

            $first = false;
        }

        $variantRows = array_filter($lines, fn (array $line) => $line['option'] !== null);

        if ($variantRows !== [] && count($variantRows) !== count($lines)) {
            return ['row' => array_key_first($lines), 'message' => 'Semua baris produk bervarian harus punya Nama Varian dan Opsi Varian.'];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function create(array $lines, int $userId): void
    {
        $base = $lines[0];
        $hasVariants = $base['option'] !== null;
        $manageStock = $base['manage_stock'];

        $category = Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($base['category'])])->first()
            ?? Category::create(['name' => $base['category']]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => $base['name'],
            'description' => $base['description'],
            'price' => $base['price'],
            'cost_price' => $base['cost_price'],
            'unit' => $base['unit'],
            'manage_stock' => $manageStock,
            'stock' => 0, // stok awal dicatat lewat StockService
            'min_stock' => $manageStock ? (int) $base['min_stock'] : 0,
            'is_active' => $base['is_active'],
        ]);

        if (! $hasVariants) {
            if ($manageStock && (int) $base['stock'] > 0) {
                $this->stock->adjust($product, (int) $base['stock'], $userId, 'Stok awal dari import');
            }

            return;
        }

        foreach (collect($lines)->groupBy(fn (array $line) => mb_strtolower($line['variant'])) as $options) {
            $mode = $options->first()['price_mode'];

            $variant = $product->variants()->create([
                'name' => $options->first()['variant'],
                'is_required' => true,
                'allow_multiple' => false,
                'price_mode' => $mode,
            ]);

            foreach ($options as $line) {
                $variant->options()->create([
                    'label' => $line['option'],
                    // Harga opsi kosong: "Ganti" ikut harga jual, "Tambah" tanpa tambahan.
                    'price' => $line['option_price'] ?? ($mode === ProductVariant::PRICE_MODE_ADD ? 0 : $base['price']),
                    'cost_price' => $line['cost_price'],
                    'stock' => (int) $line['stock'],
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        $text = function (string $key) use ($row): ?string {
            $value = trim((string) ($row[$key] ?? ''));

            // Apostrof pengaman formula dari hasil export (ExcelSafe) dibuang lagi.
            return $value === '' ? null : preg_replace("/^'(?=[=+\\-@])/", '', $value);
        };

        $stock = $text('stok');
        $unlimited = $stock !== null && mb_strtolower($stock) === mb_strtolower(ProductsExport::UNLIMITED);

        return [
            'name' => $text('nama_produk'),
            'category' => $text('kategori'),
            'price' => $this->number($text('harga_jual')),
            'cost_price' => $this->number($text('harga_modal')),
            'unit' => mb_strtolower($text('satuan') ?? 'pcs'),
            'manage_stock' => ! $unlimited,
            'stock' => $unlimited ? null : $this->number($stock),
            'min_stock' => $this->number($text('stok_minimum')),
            'description' => $text('deskripsi'),
            'is_active' => ! in_array(mb_strtolower($text('aktif') ?? 'ya'), ['tidak', 'nonaktif', 'no', '0', 'false'], true),
            'variant' => $text('nama_varian'),
            'option' => $text('opsi_varian'),
            'price_mode' => mb_strtolower($text('tipe_harga') ?? '') === 'tambah' ? ProductVariant::PRICE_MODE_ADD : ProductVariant::PRICE_MODE_REPLACE,
            'option_price' => $this->number($text('harga_opsi')),
        ];
    }

    /** "Rp85.000" atau "85.000,50" → angka. Teks lain dibiarkan agar ditolak validator. */
    private function number(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/^rp\s*|\s+/i', '', $value);

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $value)) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return $value;
    }
}
