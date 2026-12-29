<?php

namespace App\Http\Controllers\Web;

use App\Exports\CustomersExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Imports\CustomersImport;
use App\Models\Customer;
use App\Services\CustomerImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerImportService $importer) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));

        $show = in_array($request->query('show'), ['active', 'vip'], true) ? $request->query('show') : '';

        $customers = Customer::query()
            ->when($show === 'active', fn ($query) => $query->where('is_active', true))
            ->when($show === 'vip', fn ($query) => $query->where('type', Customer::TYPE_VIP))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function ($q) use ($term) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$term]);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => Customer::count(),
            'active' => Customer::where('is_active', true)->count(),
            'vip' => Customer::where('type', Customer::TYPE_VIP)->count(),
        ];

        return view('customers.index', [
            // Edit yang gagal validasi dibuka lagi sebagai edit, bukan tambah baru.
            'editing' => old('customer_id') ? Customer::find((int) old('customer_id')) : null,
            'customers' => $customers,
            'search' => $search,
            'show' => $show,
            'types' => Customer::TYPES,
            'genders' => Customer::GENDERS,
            'stats' => $stats,
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        Customer::create($this->payload($request));

        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->payload($request));

        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil dihapus.');
    }

    /** Export semua pelanggan ke XLSX. */
    public function export(): BinaryFileResponse
    {
        return Excel::download(new CustomersExport, 'pelanggan-'.now()->format('Ymd-His').'.xlsx');
    }

    /** Template import (heading + contoh 1 baris) — supaya kolom tidak salah ketik. */
    public function template(): BinaryFileResponse
    {
        $export = new class implements FromArray, ShouldAutoSize, WithHeadings
        {
            public function array(): array
            {
                return [[
                    'Budi Santoso', '08123456789', 'budi@example.com', 'Jl. Merdeka No. 1',
                    'Bandung', '1995-08-17', 'pria', 'reguler', 'Pelanggan percobaan', 'Ya',
                ]];
            }

            public function headings(): array
            {
                return ['Nama Lengkap', 'No HP / WhatsApp', 'Email', 'Alamat', 'Kota', 'Tanggal Lahir', 'Jenis Kelamin', 'Tipe', 'Catatan', 'Aktif'];
            }
        };

        return Excel::download($export, 'template-pelanggan.xlsx');
    }

    /** Import dari XLSX/CSV yang diunggah. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $import = new CustomersImport;
        Excel::import($import, $request->file('file'));

        $result = $this->importer->import($import->rows, $request->user()->id);

        $message = $result['imported'].' pelanggan berhasil diimpor.';

        if ($result['failed'] !== []) {
            $preview = collect($result['failed'])
                ->take(3)
                ->map(fn ($item) => "Baris {$item['row']}: {$item['message']}")
                ->implode(' ');
            $message .= ' '.count($result['failed']).' baris gagal: '.$preview;
        }

        return redirect()->route('customers.index')->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CustomerRequest $request): array
    {
        return [
            'name' => $request->string('name')->toString(),
            'phone' => $request->string('phone')->toString(),
            'email' => $request->filled('email') ? $request->string('email')->toString() : null,
            'address' => $request->filled('address') ? $request->string('address')->toString() : null,
            'city' => $request->filled('city') ? $request->string('city')->toString() : null,
            'birth_date' => $request->filled('birth_date') ? $request->input('birth_date') : null,
            'gender' => $request->filled('gender') ? $request->string('gender')->toString() : null,
            'type' => $request->string('type')->toString(),
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
