<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiscountRequest;
use App\Models\Discount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscountController extends Controller
{
    public function index(Request $request): View
    {
        $discounts = Discount::query()->orderBy('name')->get();

        return view('discounts.index', [
            'discounts' => $discounts,
            'stats' => [
                'total' => $discounts->count(),
                'active' => $discounts->where('is_active', true)->count(),
                // "Nominal" di referensi = jumlah diskon bertipe nominal (bukan persen).
                'nominal' => $discounts->where('type', Discount::TYPE_NOMINAL)->count(),
            ],
        ]);
    }

    public function store(DiscountRequest $request): RedirectResponse
    {
        Discount::create($this->payload($request));

        return redirect()->route('discounts.index')->with('status', 'Diskon berhasil ditambahkan.');
    }

    public function update(DiscountRequest $request, Discount $discount): RedirectResponse
    {
        $discount->update($this->payload($request));

        return redirect()->route('discounts.index')->with('status', 'Diskon berhasil diperbarui.');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $discount->delete();

        return redirect()->route('discounts.index')->with('status', 'Diskon berhasil dihapus.');
    }

    public function toggle(Discount $discount): RedirectResponse
    {
        $discount->update(['is_active' => ! $discount->is_active]);

        return redirect()->route('discounts.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(DiscountRequest $request): array
    {
        return [
            'name' => $request->string('name')->toString(),
            'type' => $request->string('type')->toString(),
            'value' => $request->input('value'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
