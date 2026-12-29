<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

/**
 * Import pelanggan dari Excel (maks 1000 baris) dengan validasi per baris
 * dan laporan baris yang gagal — tidak ada baris valid yang hilang gara-gara satu baris salah.
 */
class CustomerImportService
{
    public const MAX_ROWS = 1000;

    /**
     * @param  iterable<int, array<string, mixed>|Collection<string, mixed>>  $rows
     * @return array{imported: int, failed: array<int, array{row: int, message: string}>}
     */
    public function import(iterable $rows, ?int $userId = null): array
    {
        $imported = 0;
        $failed = [];
        $rowNumber = 1; // baris 1 = heading

        foreach ($rows as $row) {
            $rowNumber++;

            if ($rowNumber > self::MAX_ROWS + 1) {
                $failed[] = ['row' => $rowNumber, 'message' => 'Melebihi batas '.self::MAX_ROWS.' baris. Sisa baris dilewati.'];

                break;
            }

            $data = $this->normalize($row);
            $validator = Validator::make($data, $this->rules(), $this->messages());

            if ($validator->fails()) {
                $failed[] = ['row' => $rowNumber, 'message' => $validator->errors()->first()];

                continue;
            }

            Customer::create($data);
            $imported++;
        }

        return ['imported' => $imported, 'failed' => $failed];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(mixed $row): array
    {
        $row = $row instanceof Collection ? $row->all() : (array) $row;

        $pick = function (array $keys) use ($row): ?string {
            foreach ($keys as $key) {
                if (array_key_exists($key, $row) && filled($row[$key])) {
                    return trim((string) $row[$key]);
                }
            }

            return null;
        };

        $phone = $pick(['no_hp_whatsapp', 'no_hp', 'telepon', 'phone', 'wa']);

        // Excel kadang membaca nomor 0812... sebagai angka → normalisasi ke string digit.
        if ($phone !== null) {
            $phone = preg_replace('/\D+/', '', $phone) ?? $phone;
        }

        $birthDate = $pick(['tanggal_lahir', 'tgl_lahir']);

        return [
            'name' => $pick(['nama_lengkap', 'nama', 'name']),
            'phone' => $phone,
            'email' => $pick(['email']),
            'address' => $pick(['alamat', 'address']),
            'city' => $pick(['kota', 'city']),
            'birth_date' => $birthDate ? $this->parseDate($birthDate) : null,
            'gender' => $this->normalizeGender($pick(['jenis_kelamin', 'gender'])),
            'type' => $this->normalizeType($pick(['tipe', 'type'])),
            'notes' => $pick(['catatan', 'notes']),
            'is_active' => $this->normalizeActive($pick(['aktif', 'active', 'is_active'])),
        ];
    }

    private function parseDate(string $value): ?string
    {
        // Terima format Y-m-d maupun d/m/Y dari Excel.
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null; // biar validator yang menolak dengan pesan jelas
    }

    private function normalizeGender(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $value = strtolower($value);

        return match (true) {
            in_array($value, ['pria', 'l', 'laki-laki', 'male'], true) => 'pria',
            in_array($value, ['wanita', 'p', 'perempuan', 'female'], true) => 'wanita',
            default => $value,
        };
    }

    private function normalizeType(?string $value): string
    {
        $value = strtolower((string) $value);

        return array_key_exists($value, Customer::TYPES) ? $value : Customer::TYPE_REGULER;
    }

    private function normalizeActive(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        return ! in_array(strtolower($value), ['tidak', 'nonaktif', 'no', '0', 'false'], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:140'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:pria,wanita'],
            'type' => ['required', 'in:reguler,vip,grosir'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => 'Nama Lengkap wajib diisi.',
            'name.max' => 'Nama Lengkap maksimal 140 karakter.',
            'phone.required' => 'No HP / WhatsApp wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'birth_date.date' => 'Tanggal Lahir tidak valid (pakai YYYY-MM-DD atau DD/MM/YYYY).',
            'birth_date.before' => 'Tanggal Lahir harus sebelum hari ini.',
            'gender.in' => 'Jenis Kelamin harus pria/wanita.',
        ];
    }
}
