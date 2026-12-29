<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    public function store(ProductVariantRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $variant = $product->variants()->create([
                'name' => $request->string('name')->toString(),
                'is_required' => $request->boolean('is_required', true),
                'allow_multiple' => $request->boolean('allow_multiple'),
                'price_mode' => $request->string('price_mode')->toString(),
            ]);

            $this->createOptions($variant, $request->input('options', []));
        });

        return redirect()->route('products.index')
            ->with('status', 'Varian berhasil ditambahkan.')
            ->with('variant_product', $product->id);
    }

    public function update(ProductVariantRequest $request, ProductVariant $variant): RedirectResponse
    {
        DB::transaction(function () use ($request, $variant) {
            $variant->update([
                'name' => $request->string('name')->toString(),
                'is_required' => $request->boolean('is_required', true),
                'allow_multiple' => $request->boolean('allow_multiple'),
                'price_mode' => $request->string('price_mode')->toString(),
            ]);

            // Opsi lama di-soft-delete lalu ditulis ulang — form selalu kirim daftar opsi lengkap.
            $variant->options()->delete();
            $this->createOptions($variant, $request->input('options', []));
        });

        return redirect()->route('products.index')
            ->with('status', 'Varian berhasil diperbarui.')
            ->with('variant_product', $variant->product_id);
    }

    public function destroy(ProductVariant $variant): RedirectResponse
    {
        $productId = $variant->product_id;

        DB::transaction(function () use ($variant) {
            $variant->options()->delete();
            $variant->delete();
        });

        return redirect()->route('products.index')
            ->with('status', 'Varian berhasil dihapus.')
            ->with('variant_product', $productId);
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
