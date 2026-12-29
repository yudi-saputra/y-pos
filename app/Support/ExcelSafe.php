<?php

namespace App\Support;

class ExcelSafe
{
    /**
     * Cegah CSV/Excel formula injection (CWE-1236): teks yang diawali =, +, -, @,
     * tab, atau CR bisa dianggap Excel/Sheets sebagai formula aktif saat file
     * dibuka, padahal isinya cuma data pelanggan/produk yang diinput user.
     * Tambah apostrof di depan supaya dipaksa jadi teks literal.
     */
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }
}
