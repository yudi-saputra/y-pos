<?php

namespace App\Exports;

use App\Support\ExcelSafe;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Export ringkasan laporan (PRD §F): satu sheet berisi kartu statistik,
 * breakdown metode bayar, dan ranking produk.
 */
class ReportExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @param  array<int, array{0: string, 1: string|int|float}>  $summaryRows
     * @param  array<int, array{0: string, 1: int, 2: float}>  $paymentRows
     * @param  array<int, array{0: string, 1: int, 2: float}>  $rankingRows
     */
    public function __construct(
        private readonly string $periodLabel,
        private readonly array $summaryRows,
        private readonly array $paymentRows,
        private readonly array $rankingRows,
    ) {}

    /**
     * @return array<int, array<int, string|int|float>>
     */
    public function array(): array
    {
        $rows = [
            ['Periode', $this->periodLabel],
            [],
            ['RINGKASAN', 'NILAI'],
        ];

        foreach ($this->summaryRows as $row) {
            $rows[] = $row;
        }

        $rows[] = [];
        $rows[] = ['METODE PEMBAYARAN', 'JUMLAH TRX', 'TOTAL'];

        foreach ($this->paymentRows as $row) {
            $rows[] = $row;
        }

        $rows[] = [];
        $rows[] = ['PRODUK TERLARIS', 'QTY', 'TOTAL'];

        foreach ($this->rankingRows as $row) {
            $rows[] = $row;
        }

        return array_map(
            fn ($row) => is_array($row) ? ExcelSafe::row($row) : $row,
            $rows
        );
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [];
    }
}
