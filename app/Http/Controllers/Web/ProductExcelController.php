<?php

namespace App\Http\Controllers\Web;

use App\Exports\ProductsExport;
use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
use App\Services\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Import, export, dan template Excel produk (khusus owner). */
class ProductExcelController extends Controller
{
    public function export(): BinaryFileResponse
    {
        return Excel::download(new ProductsExport, 'produk-'.now()->format('Ymd-His').'.xlsx');
    }

    /** Template: heading + contoh produk biasa dan produk bervarian. */
    public function template(): BinaryFileResponse
    {
        $export = new class implements FromArray, ShouldAutoSize, WithHeadings
        {
            public function array(): array
            {
                return [
                    ['Serum Wajah 30ml', 'Skincare', 85000, 50000, 'pcs', 20, 5, 'Contoh produk biasa', 'Ya', '', '', '', ''],
                    ['Flatshoes Polos', 'Flatshoes', 120000, 70000, 'pair', 10, 2, 'Contoh produk bervarian', 'Ya', 'Ukuran', '38', 'Ganti', 120000],
                    ['Flatshoes Polos', '', '', 70000, 'pair', 8, '', '', '', 'Ukuran', '39', 'Ganti', 125000],
                ];
            }

            public function headings(): array
            {
                return ProductsExport::HEADINGS;
            }
        };

        return Excel::download($export, 'template-produk.xlsx');
    }

    public function import(Request $request, ProductImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $import = new ProductsImport;
        Excel::import($import, $request->file('file'));

        $result = $importer->import($import->rows, $request->user()->id);

        $message = $result['imported'].' produk berhasil diimpor.';

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' dilewati karena namanya sudah ada.';
        }

        if ($result['failed'] !== []) {
            $preview = collect($result['failed'])
                ->take(3)
                ->map(fn (array $item) => "Baris {$item['row']}: {$item['message']}")
                ->implode(' ');
            $message .= ' '.count($result['failed']).' produk gagal. '.$preview;
        }

        return redirect()->route('products.index')->with('status', $message);
    }
}
