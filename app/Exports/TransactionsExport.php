<?php

namespace App\Exports;

use App\Support\ExcelSafe;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * Export daftar transaksi dari tab Transaksi: isinya mengikuti filter di layar
 * (periode, status, metode bayar, pencarian).
 */
class TransactionsExport implements FromArray, ShouldAutoSize
{
    public const HEADINGS = ['Tanggal', 'Jam', 'No. Invoice', 'Pelanggan', 'Kasir', 'Item', 'Metode', 'Status', 'Total'];

    /**
     * @param  array<int, array<int, string|int|float>>  $rows  Urutan kolom sesuai HEADINGS.
     */
    public function __construct(
        private readonly string $periodLabel,
        private readonly string $filterLabel,
        private readonly array $rows,
    ) {}

    /**
     * @return array<int, array<int, string|int|float>>
     */
    public function array(): array
    {
        return array_map(fn (array $row) => ExcelSafe::row($row), [
            ['Periode', $this->periodLabel],
            ['Filter', $this->filterLabel],
            [],
            self::HEADINGS,
            ...$this->rows,
            [],
            ['Total', '', '', '', '', '', '', '', array_sum(array_column($this->rows, 8))],
        ]);
    }
}
