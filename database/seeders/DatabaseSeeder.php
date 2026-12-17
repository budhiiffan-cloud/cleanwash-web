<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Petugas;
use App\Models\TarifLayanan;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['nama' => 'Admin CleanWash', 'username' => 'admin', 'peran' => 'ADMIN'],
            ['nama' => 'Siti (Petugas Penerimaan)', 'username' => 'penerimaan', 'peran' => 'PENERIMAAN'],
            ['nama' => 'Budi (Petugas Produksi)', 'username' => 'produksi', 'peran' => 'PRODUKSI'],
            ['nama' => 'Andi (Kurir Antar Pakaian)', 'username' => 'kurir', 'peran' => 'KURIR'],
            ['nama' => 'Rizky (Kurir 2)', 'username' => 'kurir2', 'peran' => 'KURIR'],
        ];

        foreach ($akun as $item) {
            Petugas::updateOrCreate(
                ['username' => $item['username']],
                [
                    'nama' => $item['nama'],
                    'password' => Hash::make('password123'),
                    'peran' => $item['peran'],
                    'aktif' => true,
                ]
            );
        }

        if (Pelanggan::count() === 0) {
            Pelanggan::create([
                'nama' => 'Iffan Budhi W',
                'telepon' => '081234567890',
                'alamat' => 'Jl. Mayor Bismo No. 12, Kota Kediri',
                'kredit_diizinkan' => true,
                'batas_kredit' => 250000,
            ]);
            Pelanggan::create([
                'nama' => 'Rina Kartika',
                'telepon' => '085711223344',
                'alamat' => 'Jl. Soekarno Hatta No. 45, Kediri',
                'kredit_diizinkan' => false,
                'batas_kredit' => 0,
            ]);
            Pelanggan::create([
                'nama' => 'Ahmad Fauzi',
                'telepon' => '082199887766',
                'alamat' => 'Perum Griya Intan Blok C-7, Kediri',
                'kredit_diizinkan' => true,
                'batas_kredit' => 150000,
            ]);
        }

        if (Layanan::count() === 0) {
            $layananData = [
                ['nama' => 'Cuci Setrika', 'basis_harga' => 'KG', 'kecepatan' => 'REGULER', 'harga' => 7000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI']],
                ['nama' => 'Cuci Setrika Express', 'basis_harga' => 'KG', 'kecepatan' => 'EXPRESS', 'harga' => 12000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI']],
                ['nama' => 'Cuci Lipat (Tanpa Setrika)', 'basis_harga' => 'KG', 'kecepatan' => 'REGULER', 'harga' => 5000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'SELESAI']],
                ['nama' => 'Cuci Sepatu', 'basis_harga' => 'ITEM', 'kecepatan' => 'REGULER', 'harga' => 25000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'SELESAI']],
                ['nama' => 'Dry Clean Jas / Kebaya', 'basis_harga' => 'ITEM', 'kecepatan' => 'EXPRESS', 'harga' => 35000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI']],
                ['nama' => 'Cuci Bedcover Besar', 'basis_harga' => 'ITEM', 'kecepatan' => 'REGULER', 'harga' => 30000, 'tahapan' => ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'SELESAI']],
            ];

            foreach ($layananData as $l) {
                $layanan = Layanan::create([
                    'nama' => $l['nama'],
                    'basis_harga' => $l['basis_harga'],
                    'kecepatan' => $l['kecepatan'],
                    'tahapan' => $l['tahapan'],
                    'aktif' => true,
                ]);

                TarifLayanan::create([
                    'id_layanan' => $layanan->id,
                    'berlaku_mulai' => now()->subDays(30),
                    'berlaku_sampai' => null,
                    'harga_satuan' => $l['harga'],
                ]);
            }
        }

        if (Voucher::count() === 0) {
            Voucher::create([
                'nomor_voucher' => 'CLEANWASH10K',
                'nilai' => 10000,
                'berlaku_mulai' => now()->subDays(5),
                'berlaku_sampai' => now()->addDays(30),
                'status' => 'AKTIF',
            ]);
            Voucher::create([
                'nomor_voucher' => 'PROMO25K',
                'nilai' => 25000,
                'berlaku_mulai' => now()->subDays(5),
                'berlaku_sampai' => now()->addDays(30),
                'status' => 'AKTIF',
            ]);
        }
    }
}
