<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'unit' => ['required', 'string', Rule::in(Product::UNITS)],
            'manage_stock' => ['boolean'],
            'stock' => ['exclude_unless:manage_stock,1', 'integer', 'min:0', 'max:1000000'],
            'min_stock' => ['exclude_unless:manage_stock,1', 'integer', 'min:0', 'max:1000000'],
            'is_priority' => ['boolean'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:2048'],

            // Varian dikelola langsung dari form produk (toggle "Produk memiliki varian").
            'has_variants' => ['boolean'],
            'variants' => ['exclude_unless:has_variants,1', 'required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['exclude_unless:has_variants,1', 'required', 'string', 'max:80'],
            'variants.*.is_required' => ['nullable', 'boolean'],
            'variants.*.allow_multiple' => ['nullable', 'boolean'],
            'variants.*.price_mode' => ['exclude_unless:has_variants,1', 'required', Rule::in([ProductVariant::PRICE_MODE_ADD, ProductVariant::PRICE_MODE_REPLACE])],
            'variants.*.options' => ['exclude_unless:has_variants,1', 'required', 'array', 'min:1'],
            'variants.*.options.*.label' => ['exclude_unless:has_variants,1', 'required', 'string', 'max:80'],
            'variants.*.options.*.price' => ['exclude_unless:has_variants,1', 'required', 'numeric', 'min:0', 'max:999999999999.99'],
            'variants.*.options.*.cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'variants.*.options.*.stock' => ['exclude_unless:has_variants,1', 'required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.options.*.expired_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 160 karakter.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.numeric' => 'Harga jual harus berupa angka.',
            'price.min' => 'Harga jual tidak boleh negatif.',
            'cost_price.numeric' => 'Harga modal harus berupa angka.',
            'cost_price.min' => 'Harga modal tidak boleh negatif.',
            'unit.required' => 'Satuan wajib dipilih.',
            'unit.in' => 'Satuan tidak dikenal.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'stock.max' => 'Stok maksimal 1.000.000.',
            'min_stock.integer' => 'Stok minimum harus berupa angka bulat.',
            'min_stock.min' => 'Stok minimum tidak boleh negatif.',
            'min_stock.max' => 'Stok minimum maksimal 1.000.000.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'image.image' => 'Foto produk harus berupa gambar.',
            'image.max' => 'Ukuran foto produk maksimal 2 MB.',
            'variants.required' => 'Tambahkan minimal satu varian produk.',
            'variants.array' => 'Data varian tidak valid.',
            'variants.min' => 'Tambahkan minimal satu varian produk.',
            'variants.*.name.required' => 'Nama varian wajib diisi.',
            'variants.*.name.max' => 'Nama varian maksimal 80 karakter.',
            'variants.*.price_mode.required' => 'Tipe harga varian wajib dipilih.',
            'variants.*.price_mode.in' => 'Tipe harga varian tidak dikenal.',
            'variants.*.options.required' => 'Tambahkan minimal satu opsi varian.',
            'variants.*.options.array' => 'Daftar opsi varian tidak valid.',
            'variants.*.options.min' => 'Tambahkan minimal satu opsi varian.',
            'variants.*.options.*.label.required' => 'Nama opsi varian wajib diisi.',
            'variants.*.options.*.label.max' => 'Nama opsi varian maksimal 80 karakter.',
            'variants.*.options.*.price.required' => 'Harga opsi varian wajib diisi.',
            'variants.*.options.*.price.numeric' => 'Harga opsi varian harus berupa angka.',
            'variants.*.options.*.price.min' => 'Harga opsi varian tidak boleh negatif.',
            'variants.*.options.*.cost_price.numeric' => 'Modal opsi varian harus berupa angka.',
            'variants.*.options.*.cost_price.min' => 'Modal opsi varian tidak boleh negatif.',
            'variants.*.options.*.stock.required' => 'Stok opsi varian wajib diisi.',
            'variants.*.options.*.stock.integer' => 'Stok opsi varian harus berupa angka bulat.',
            'variants.*.options.*.stock.min' => 'Stok opsi varian tidak boleh negatif.',
            'variants.*.options.*.stock.max' => 'Stok opsi varian maksimal 1.000.000.',
            'variants.*.options.*.expired_at.date' => 'Tanggal kedaluwarsa opsi varian tidak valid.',
        ];
    }
}
