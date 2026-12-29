<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductVariantRequest extends FormRequest
{
    /** Error varian masuk bag `variant` supaya bottom sheet produk tidak ikut terbuka. */
    protected $errorBag = 'variant';

    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Buka lagi bottom sheet varian produk terkait saat validasi gagal.
        if ($this->route('product') instanceof Product) {
            session()->flash('variant_product', $this->route('product')->id);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'is_required' => ['boolean'],
            'allow_multiple' => ['boolean'],
            'price_mode' => ['required', Rule::in([ProductVariant::PRICE_MODE_ADD, ProductVariant::PRICE_MODE_REPLACE])],

            'options' => ['required', 'array', 'min:1'],
            'options.*.label' => ['required', 'string', 'max:80'],
            'options.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'options.*.cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'options.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'options.*.expired_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama varian wajib diisi.',
            'name.max' => 'Nama varian maksimal 80 karakter.',
            'price_mode.required' => 'Tipe harga wajib dipilih.',
            'price_mode.in' => 'Tipe harga tidak dikenal.',
            'options.required' => 'Tambahkan minimal satu opsi varian.',
            'options.min' => 'Tambahkan minimal satu opsi varian.',
            'options.*.label.required' => 'Nama opsi wajib diisi.',
            'options.*.label.max' => 'Nama opsi maksimal 80 karakter.',
            'options.*.price.required' => 'Harga opsi wajib diisi.',
            'options.*.price.numeric' => 'Harga opsi harus berupa angka.',
            'options.*.price.min' => 'Harga opsi tidak boleh negatif.',
            'options.*.cost_price.numeric' => 'Modal opsi harus berupa angka.',
            'options.*.cost_price.min' => 'Modal opsi tidak boleh negatif.',
            'options.*.stock.required' => 'Stok opsi wajib diisi.',
            'options.*.stock.integer' => 'Stok opsi harus berupa angka bulat.',
            'options.*.stock.min' => 'Stok opsi tidak boleh negatif.',
            'options.*.expired_at.date' => 'Tanggal kedaluwarsa tidak valid.',
        ];
    }
}
