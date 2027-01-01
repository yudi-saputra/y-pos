<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $categoryFilter = $request->integer('category');
        $stockFilter = in_array($request->query('stock'), ['low', 'empty'], true) ? $request->query('stock') : '';

        $products = Product::query()
            ->with(['category:id,name,icon', 'variants.options'])
            ->when($search !== '', function ($query) use ($search) {
                // LOWER + LIKE: portabel Postgres & SQLite (test pakai sqlite :memory:).
                $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']);
            })
            ->when($categoryFilter > 0, fn ($query) => $query->where('category_id', $categoryFilter))
            ->orderByDesc('is_priority')
            ->orderBy('name')
            ->get();

        // Status stok dihitung di model (termasuk total opsi varian), jadi disaring di koleksi.
        if ($stockFilter !== '') {
            $products = $products->filter(fn (Product $product) => $product->stockStatus() === $stockFilter)->values();
        }

        $categories = Category::query()->ordered()->get(['id', 'name', 'icon']);

        // Statistik mengikuti status tiap produk (produk bervarian memakai total stok opsi).
        $allProducts = Product::query()->with('variants.options')->get(['id', 'manage_stock', 'stock', 'min_stock']);

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'units' => Product::UNITS,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'stockFilter' => $stockFilter,
            // Edit yang gagal validasi dibuka lagi sebagai edit, bukan tambah baru.
            'editing' => old('product_id') ? Product::find((int) old('product_id')) : null,
            'stats' => [
                'total' => $allProducts->count(),
                'low' => $allProducts->filter(fn (Product $product) => $product->stockStatus() === 'low')->count(),
                'empty' => $allProducts->filter(fn (Product $product) => $product->stockStatus() === 'empty')->count(),
            ],
            'perCategory' => Product::query()
                ->selectRaw('category_id, count(*) as total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id'),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->payload($request);
        $hasVariants = $request->boolean('has_variants') && $request->has('variants');
        $initialStock = $data['stock'];
        $data['stock'] = 0; // stok awal masuk lewat StockService (tercatat sebagai restok)

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($data, $request, $hasVariants, $initialStock) {
            $product = Product::create($data);

            if ($hasVariants) {
                // Stok produk induk tidak dipakai saat bervarian (ERD §2.4).
                $this->syncVariants($product, $request->input('variants', []));
            } elseif ($product->manage_stock && $initialStock > 0) {
                $this->stock->adjust($product, $initialStock, $request->user()->id, 'Stok awal produk');
            }
        });

        return redirect()->route('products.index')->with('status', 'Produk berhasil ditambahkan.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->payload($request);
        $hasVariants = $request->boolean('has_variants') && $request->has('variants');

        // Stok tidak ikut diubah di sini — pakai menu Sesuaikan Stok agar ada mutasi.
        unset($data['stock']);

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image_path);
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $data, $hasVariants, $request) {
            $product->update($data);

            if ($hasVariants) {
                $this->syncVariants($product, $request->input('variants', []));
            } else {
                // Toggle varian dimatikan → seluruh varian lama di-soft-delete.
                $this->deleteAllVariants($product);
            }
        });

        return redirect()->route('products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('status', 'Produk berhasil dihapus.');
    }

    /** Hapus produk terpilih, atau semuanya. Soft delete: riwayat transaksi tetap utuh. */
    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'all' => ['sometimes', 'boolean'],
            'ids' => ['required_without:all', 'array'],
            'ids.*' => ['integer'],
        ], ['ids.required_without' => 'Pilih minimal satu produk.']);

        $count = Product::query()
            ->unless($request->boolean('all'), fn ($query) => $query->whereKey($data['ids'] ?? []))
            ->delete();

        return redirect()->route('products.index')->with('status', $count.' produk dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProductRequest $request): array
    {
        $manageStock = $request->boolean('manage_stock', true);

        return [
            'name' => $request->string('name')->toString(),
            'category_id' => $request->integer('category_id'),
            'price' => $request->input('price'),
            'cost_price' => $request->filled('cost_price') ? $request->input('cost_price') : null,
            'unit' => $request->string('unit')->toString(),
            'manage_stock' => $manageStock,
            'stock' => $manageStock ? $request->integer('stock') : 0,
            'min_stock' => $manageStock ? $request->integer('min_stock') : 0,
            'is_priority' => $request->boolean('is_priority'),
            'is_active' => $request->boolean('is_active', true),
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
        ];
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Sinkronkan daftar varian (beserta opsinya) dari form produk.
     * Varian lama yang tidak dikirim di-soft-delete; opsi tiap varian ditulis ulang.
     *
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $keptIds = [];

        foreach ($variants as $payload) {
            $variantId = (int) ($payload['id'] ?? 0);
            $existing = $variantId > 0
                ? $product->variants()->whereKey($variantId)->first()
                : null;

            $attributes = [
                'name' => (string) ($payload['name'] ?? ''),
                'is_required' => (bool) ($payload['is_required'] ?? true),
                'allow_multiple' => (bool) ($payload['allow_multiple'] ?? false),
                'price_mode' => (string) ($payload['price_mode'] ?? ProductVariant::PRICE_MODE_REPLACE),
            ];

            if ($existing) {
                $existing->update($attributes);
                // Opsi lama di-soft-delete lalu ditulis ulang — form selalu kirim daftar lengkap.
                $existing->options()->delete();
                $this->createOptions($existing, $payload['options'] ?? []);
                $keptIds[] = $existing->id;

                continue;
            }

            $variant = $product->variants()->create($attributes);
            $this->createOptions($variant, $payload['options'] ?? []);
            $keptIds[] = $variant->id;
        }

        $product->variants()
            ->when($keptIds !== [], fn ($query) => $query->whereNotIn('id', $keptIds))
            ->get()
            ->each(fn (ProductVariant $variant) => $this->deleteVariant($variant));
    }

    private function deleteAllVariants(Product $product): void
    {
        $product->variants()->get()->each(fn (ProductVariant $variant) => $this->deleteVariant($variant));
    }

    private function deleteVariant(ProductVariant $variant): void
    {
        $variant->options()->delete();
        $variant->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function createOptions(ProductVariant $variant, array $options): void
    {
        foreach ($options as $option) {
            $variant->options()->create([
                'label' => (string) $option['label'],
                'price' => $option['price'],
                'cost_price' => filled($option['cost_price'] ?? null) ? $option['cost_price'] : null,
                'stock' => (int) $option['stock'],
                'expired_at' => filled($option['expired_at'] ?? null) ? $option['expired_at'] : null,
                'is_active' => true,
            ]);
        }
    }
}
