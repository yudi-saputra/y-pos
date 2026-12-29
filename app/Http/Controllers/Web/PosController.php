<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Layar Kasir (POS) — PRD §D.
 * Data dirender server untuk paint pertama; setelah pull sync, grid diisi ulang dari IndexedDB.
 */
class PosController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->visible()->ordered()->get(['id', 'uuid', 'name', 'icon']);

        $products = Product::query()
            ->with(['category:id,name,icon', 'variants.options'])
            ->where('is_active', true)
            // Kategori tersembunyi tidak tampil di layar Kasir (PRD US-03 & aturan bisnis 9).
            // Tetap terhitung di laporan historis karena transaksi memakai snapshot item.
            ->whereHas('category', fn ($query) => $query->visible())
            ->orderByDesc('is_priority')
            ->orderBy('name')
            ->get();

        $counts = $products->countBy('category_id');

        // Modal (HPP) tidak pernah dikirim ke browser kasir.
        if (! $request->user()->isOwner()) {
            $products->each(function (Product $product) {
                $product->cost_price = null;
                $product->variants->each(fn ($variant) => $variant->options->each(fn ($option) => $option->cost_price = null));
            });
        }

        // Varian hanya dikirim untuk produk yang punya varian (pemilih opsi di layar Kasir).
        $variants = $products
            ->filter(fn (Product $product) => $product->variants->isNotEmpty())
            ->mapWithKeys(fn (Product $product) => [
                $product->uuid => $product->variants->map(fn ($variant) => [
                    'uuid' => $variant->uuid,
                    'name' => $variant->name,
                    'is_required' => $variant->is_required,
                    'allow_multiple' => $variant->allow_multiple,
                    'price_mode' => $variant->price_mode,
                    'options' => $variant->options->map(fn ($option) => [
                        'uuid' => $option->uuid,
                        'label' => $option->label,
                        'price' => $option->price !== null ? (float) $option->price : null,
                        'cost_price' => $option->cost_price !== null ? (float) $option->cost_price : null,
                        'stock' => $option->stock,
                    ])->all(),
                ])->all(),
            ])
            ->all();

        return view('pos.index', [
            'categories' => $categories,
            'products' => $products,
            'counts' => $counts,
            'variants' => $variants,
        ]);
    }
}
