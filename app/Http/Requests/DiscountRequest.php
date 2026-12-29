<?php

namespace App\Http\Requests;

use App\Models\Discount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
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
        $discount = $this->route('discount');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('discounts', 'name')->ignore($discount?->id)->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::in([Discount::TYPE_PERCENT, Discount::TYPE_NOMINAL])],
            // Persentase maks 100, nominal tidak dibatasi wajar di sini (bisa potong penuh).
            'value' => ['required', 'numeric', 'min:0.01', $this->input('type') === Discount::TYPE_PERCENT ? 'max:100' : 'max:999999999999.99'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama diskon wajib diisi.',
            'name.max' => 'Nama diskon maksimal 100 karakter.',
            'name.unique' => 'Nama diskon sudah dipakai.',
            'type.required' => 'Tipe diskon wajib dipilih.',
            'type.in' => 'Tipe diskon tidak dikenal.',
            'value.required' => 'Nilai diskon wajib diisi.',
            'value.numeric' => 'Nilai diskon harus berupa angka.',
            'value.min' => 'Nilai diskon harus lebih dari 0.',
            'value.max' => $this->input('type') === Discount::TYPE_PERCENT
                ? 'Persentase diskon maksimal 100%.'
                : 'Nilai diskon terlalu besar.',
        ];
    }
}
