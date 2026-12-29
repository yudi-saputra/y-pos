<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    /** Riwayat mutasi stok satu produk. */
    public function index(Product $product): View
    {
        $movements = $product->stockMovements()
            ->with('user:id,name')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('products.stock', [
            'product' => $product,
            'movements' => $movements,
        ]);
    }

    /** Form "Sesuaikan Stok". */
    public function edit(Product $product): View
    {
        return view('products.stock-adjust', ['product' => $product]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'stock.max' => 'Stok maksimal 1.000.000.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $movement = $this->stock->adjust(
            $product,
            (int) $data['stock'],
            $request->user()->id,
            $data['note'] ?? null,
        );

        if (! $movement) {
            return redirect()
                ->route('products.stock.adjust', $product)
                ->with('status', 'Stok tidak berubah.');
        }

        return redirect()
            ->route('products.stock.index', $product)
            ->with('status', 'Stok berhasil disesuaikan.');
    }

    /** Restok cepat (+qty). */
    public function restock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'qty.required' => 'Jumlah restok wajib diisi.',
            'qty.integer' => 'Jumlah restok harus berupa angka bulat.',
            'qty.min' => 'Jumlah restok minimal 1.',
        ]);

        $this->stock->restock($product, (int) $data['qty'], $request->user()->id, 'Restok cepat');

        return redirect()
            ->route('products.stock.index', $product)
            ->with('status', 'Stok berhasil ditambahkan.');
    }
}
