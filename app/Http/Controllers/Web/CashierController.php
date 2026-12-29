<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CashierRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));

        $show = in_array($request->query('show'), ['active', 'inactive'], true) ? $request->query('show') : '';

        $cashiers = User::query()
            ->when($show !== '', fn ($query) => $query->where('is_active', $show === 'active'))
            ->when($search !== '', function ($query) use ($search) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']);
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('cashiers.index', [
            // Edit yang gagal validasi dibuka lagi sebagai edit, bukan tambah baru.
            'editing' => old('cashier_id') ? User::find((int) old('cashier_id')) : null,
            'cashiers' => $cashiers,
            'search' => $search,
            'show' => $show,
            'currentUser' => $request->user(),
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
            ],
        ]);
    }

    public function store(CashierRequest $request): RedirectResponse
    {
        User::create([
            'business_id' => $request->user()->business_id,
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->string('phone')->toString(),
            'password' => $request->string('password')->toString(),
            'role' => User::ROLE_KASIR,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('cashiers.index')->with('status', 'Kasir berhasil ditambahkan.');
    }

    public function update(CashierRequest $request, User $cashier): RedirectResponse
    {
        $data = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->string('phone')->toString(),
            // Akun sendiri tidak boleh dinonaktifkan (sama seperti toggle di daftar).
            'is_active' => $cashier->is($request->user()) || $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        $cashier->update($data);

        return redirect()->route('cashiers.index')->with('status', 'Kasir berhasil diperbarui.');
    }

    public function destroy(Request $request, User $cashier): RedirectResponse
    {
        // Sumber kebenaran: kasir tidak boleh menghapus dirinya sendiri (kalau owner ada di daftar ini).
        if ($cashier->id === $request->user()->id) {
            return redirect()->route('cashiers.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $cashier->delete();

        return redirect()->route('cashiers.index')->with('status', 'Kasir berhasil dihapus.');
    }

    public function toggle(Request $request, User $cashier): RedirectResponse
    {
        if ($cashier->id === $request->user()->id) {
            return redirect()->route('cashiers.index')->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $cashier->update(['is_active' => ! $cashier->is_active]);

        return redirect()->route('cashiers.index');
    }
}
