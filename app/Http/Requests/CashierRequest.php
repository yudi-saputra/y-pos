<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashierRequest extends FormRequest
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
        $cashier = $this->route('cashier');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                // Cek semua baris termasuk soft-deleted: DB unique index tetap menolak email yang sudah pernah dipakai.
                'required', 'email', 'max:160',
                Rule::unique('users', 'email')->ignore($cashier?->id),
            ],
            'phone' => ['required', 'string', 'max:32'],
            // Password: wajib saat buat baru, opsional saat edit (kosong = tidak diubah).
            'password' => [$cashier ? 'nullable' : 'required', 'string', 'min:6'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.max' => 'Nomor telepon maksimal 32 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ];
    }
}
