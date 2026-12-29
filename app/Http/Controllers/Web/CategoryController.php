<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->ordered()->get();

        $productCounts = Product::query()
            ->whereIn('category_id', $categories->pluck('id'))
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $show = in_array($request->query('show'), ['visible', 'hidden'], true) ? $request->query('show') : '';

        return view('categories.index', [
            'categories' => $show === '' ? $categories : $categories->where('is_visible', $show === 'visible')->values(),
            'show' => $show,
            // Edit yang gagal validasi dibuka lagi sebagai edit, bukan tambah baru.
            'editing' => old('category_id') ? $categories->firstWhere('id', (int) old('category_id')) : null,
            'productCounts' => $productCounts,
            'icons' => Category::ICONS,
            'stats' => [
                'total' => $categories->count(),
                'visible' => $categories->where('is_visible', true)->count(),
                'hidden' => $categories->where('is_visible', false)->count(),
            ],
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse|JsonResponse
    {
        $category = Category::create([
            'name' => $request->string('name')->toString(),
            'icon' => $request->input('icon') ?? 'tag',
            'priority' => $request->boolean('priority'),
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        // Dipanggil dari form produk (inline quick-add) → balas JSON tanpa pindah halaman.
        if ($request->expectsJson()) {
            return response()->json([
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'icon' => $category->icon,
                ],
            ], 201);
        }

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([
            'name' => $request->string('name')->toString(),
            'icon' => $request->input('icon') ?? $category->icon,
            'priority' => $request->boolean('priority'),
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil dihapus.');
    }

    /** Toggle cepat tombol "Tampil" di kartu kategori. */
    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_visible' => ! $category->is_visible]);

        return redirect()->route('categories.index');
    }
}
