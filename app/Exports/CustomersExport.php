<?php

namespace App\Exports;

use App\Models\Customer;
use App\Support\ExcelSafe;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomersExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        return Customer::query()->orderBy('name');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['Nama Lengkap', 'No HP / WhatsApp', 'Email', 'Alamat', 'Kota', 'Tanggal Lahir', 'Jenis Kelamin', 'Tipe', 'Catatan', 'Aktif'];
    }

    /**
     * @return array<int, mixed>
     */
    public function map($customer): array
    {
        return ExcelSafe::row([
            $customer->name,
            $customer->phone,
            $customer->email,
            $customer->address,
            $customer->city,
            $customer->birth_date?->format('Y-m-d'),
            $customer->gender,
            $customer->type,
            $customer->notes,
            $customer->is_active ? 'Ya' : 'Tidak',
        ]);
    }
}
