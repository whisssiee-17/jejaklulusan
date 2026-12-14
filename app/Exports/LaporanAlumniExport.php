<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LaporanAlumniExport implements FromCollection, WithHeadings
{
    public function __construct(private Collection $baris) {}

    public function collection(): Collection
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return ['NIM', 'Nama', 'Tahun Lulus', 'Status', 'Perusahaan', 'Jabatan', 'Waktu Tunggu (bulan)', 'Kesesuaian', 'Mengisi Periode Aktif'];
    }
}
