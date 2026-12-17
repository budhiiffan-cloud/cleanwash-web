<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KurirApiController;
use App\Http\Controllers\PengantaranController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// REST API untuk Aplikasi Flutter Kurir (Bebas CSRF & Mendukung CORS)
Route::prefix('api/kurir')->group(function () {
    Route::options('/{any}', function () {
        return response('', 204)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization');
    })->where('any', '.*');

    Route::post('/login', [KurirApiController::class, 'login']);
    Route::get('/pengantaran', [KurirApiController::class, 'daftarPengantaran']);
    Route::post('/item/{detailAntar}/status', [KurirApiController::class, 'updateStatusItem']);
});

Route::get('/info-proyek', function () {
    return view('info_proyek');
})->name('info-proyek');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Kasir / Penerimaan (Didaftarkan lebih dulu agar /transaksi/buat tidak tertangkap /transaksi/{transaksi})
    Route::middleware('peran:PENERIMAAN')->group(function () {
        Route::get('/transaksi/buat', [TransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::post('/transaksi/{transaksi}/selesai-semua', [TransaksiController::class, 'selesaikanSemuaProduksi'])->name('transaksi.selesai-semua');
        Route::post('/transaksi/{transaksi}/pembayaran', [TransaksiController::class, 'catatPembayaran'])->name('transaksi.pembayaran');
        Route::post('/transaksi/{transaksi}/serahkan', [TransaksiController::class, 'serahkanPakaian'])->name('transaksi.serahkan');
    });

    // Modul Transaksi Umum (Admin, Kasir/Penerimaan, Petugas Cuci/Produksi)
    Route::middleware('peran:PENERIMAAN,PRODUKSI')->group(function () {
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])
            ->whereNumber('transaksi')
            ->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/nota', [TransaksiController::class, 'nota'])
            ->whereNumber('transaksi')
            ->name('transaksi.nota');
    });

    // Modul Produksi & Cuci
    Route::middleware('peran:PRODUKSI')->group(function () {
        Route::get('/produksi', [ProduksiController::class, 'index'])->name('produksi.index');
        Route::post('/produksi/{detail}/tahap', [ProduksiController::class, 'perbaruiTahap'])->name('produksi.tahap');
        Route::post('/produksi/{detail}/insiden', [ProduksiController::class, 'laporkanInsiden'])->name('produksi.insiden');
        Route::post('/detail-pakaian/{detail}/timbang-ulang', [TransaksiController::class, 'timbangUlang'])->name('detail.timbang-ulang');
    });

    // Modul Pengantaran & Kurir (Kasir & Kurir)
    Route::middleware('peran:PENERIMAAN,KURIR')->group(function () {
        Route::get('/pengantaran', [PengantaranController::class, 'index'])->name('pengantaran.index');
        Route::post('/pengantaran/item/{detailAntar}/status', [PengantaranController::class, 'updateItem'])->name('pengantaran.item.status');
        Route::post('/pengantaran/item/{detailAntar}/koordinat', [PengantaranController::class, 'updateKoordinat'])->name('pengantaran.item.koordinat');
    });

    // Aksi Pengantaran Khusus Kasir / Penerimaan
    Route::middleware('peran:PENERIMAAN')->group(function () {
        Route::post('/pengantaran', [PengantaranController::class, 'store'])->name('pengantaran.store');
        Route::post('/pengantaran/item/{detailAntar}/jadwalkan-ulang', [PengantaranController::class, 'jadwalkanUlang'])->name('pengantaran.item.reschedule');
        Route::post('/pengantaran/{pengantaran}/terima-setoran', [PengantaranController::class, 'terimaSetoranKasir'])->name('pengantaran.terima-setoran');
    });

    // Modul Admin Khusus
    Route::middleware('peran:ADMIN')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::post('/admin/insiden/{laporan}/setujui', [AdminController::class, 'setujuiKompensasi'])->name('admin.insiden.setujui');
        Route::post('/admin/layanan', [AdminController::class, 'storeLayanan'])->name('admin.layanan.store');
        Route::post('/admin/layanan/{layanan}/tarif', [AdminController::class, 'updateTarif'])->name('admin.layanan.tarif');
        Route::post('/admin/layanan/{layanan}/toggle', [AdminController::class, 'toggleLayanan'])->name('admin.layanan.toggle');
        Route::post('/admin/pelanggan/{pelanggan}/kredit', [AdminController::class, 'updateKreditPelanggan'])->name('admin.pelanggan.kredit');
        Route::post('/admin/pelanggan/{pelanggan}/update', [AdminController::class, 'updatePelanggan'])->name('admin.pelanggan.update');
        Route::post('/admin/voucher', [AdminController::class, 'storeVoucher'])->name('admin.voucher.store');
        Route::post('/admin/voucher/{voucher}/update', [AdminController::class, 'updateVoucher'])->name('admin.voucher.update');
        Route::post('/admin/voucher/{voucher}/hapus', [AdminController::class, 'hapusVoucher'])->name('admin.voucher.hapus');
        Route::post('/admin/petugas', [AdminController::class, 'storePetugas'])->name('admin.petugas.store');
        Route::post('/admin/petugas/{petugas}/toggle', [AdminController::class, 'togglePetugas'])->name('admin.petugas.toggle');
        Route::post('/detail-pakaian/{detail}/ubah-layanan', [TransaksiController::class, 'ubahLayanan'])->name('detail.ubah-layanan');
        Route::post('/transaksi/{transaksi}/batalkan', [TransaksiController::class, 'batalkan'])->name('transaksi.batalkan');
    });
});
