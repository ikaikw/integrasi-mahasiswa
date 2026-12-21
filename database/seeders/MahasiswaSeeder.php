<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use Illuminate\Database\Seeder;

class MahasiswaSeeder extends Seeder
{
    /** Data uji fiktif untuk praktikum, bukan data mahasiswa sebenarnya. */
    public function run(): void
    {
        $rows = [
            ['230001', 'Ayu Lestari', 2023, 'Teknologi Informasi'],
            ['230003', 'Komang Sari', 2023, 'Teknologi Informasi'],
            ['240001', 'Wayan Surya', 2024, 'Teknologi Informasi'],
            ['240002', 'Putu Dewi', 2024, 'Akuntansi'],
            ['220001', 'Nyoman Arta', 2022, 'Teknik Mesin'],
            ['230004', 'Luh Santika', 2023, 'Akuntansi'],
        ];
        foreach ($rows as [$nim, $nama, $angkatan, $jurusan]) {
            Mahasiswa::firstOrCreate(['nim' => $nim], compact('nama', 'angkatan', 'jurusan'));
        }
    }
}
