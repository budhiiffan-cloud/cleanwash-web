<?php

namespace App\Http\Controllers;

use App\Models\LaporanInsiden;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Petugas;
use App\Models\Voucher;
use App\Services\LaundryService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function __construct(
        protected LaundryService $laundryService
    ) {}

    public function index()
    {
        $laporanList = LaporanInsiden::with([
            'detail.transaksi.pelanggan',
            'detail.layanan',
            'petugas',
            'penyetuju',
            'kompensasi',
        ])->orderByRaw("CASE WHEN status = 'DIAJUKAN' THEN 0 ELSE 1 END")
          ->orderByDesc('tanggal')
          ->get();

        $layananList = Layanan::with('tarifLayanan')->orderBy('id')->get();
        $pelangganList = Pelanggan::with([
            'transaksiLaundry.pembayaran',
            'transaksiLaundry.detailPakaian.laporanInsiden.kompensasi',
        ])->orderBy('nama')->get();
        $voucherList = Voucher::with('penggunaan.transaksi')->orderByDesc('id')->get();
        $petugasList = Petugas::orderBy('id')->get();

        return view('admin.index', compact('laporanList', 'layananList', 'pelangganList', 'voucherList', 'petugasList'));
    }

    public function setujuiKompensasi(Request $request, LaporanInsiden $laporan)
    {
        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'min:0'],
            'penyelesaian' => ['required', 'in:POTONG_TAGIHAN,TUNAI'],
            'kebijakan_snapshot' => ['required', 'string'],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        $this->laundryService->setujuiKompensasi(
            $laporan,
            (float) $validated['nominal'],
            $validated['penyelesaian'],
            $validated['kebijakan_snapshot'],
            $validated['catatan_admin'] ?? null,
            Auth::id()
        );

        return redirect()->back()
            ->with('success', "Kompensasi untuk laporan #{$laporan->id} berhasil disetujui ({$validated['penyelesaian']} sebesar Rp " . number_format((float) $validated['nominal'], 0, ',', '.') . ').');
    }

    public function storeLayanan(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'basis_harga' => ['required', 'in:KG,ITEM'],
            'kecepatan' => ['required', 'in:REGULER,EXPRESS'],
            'harga_satuan' => ['required', 'numeric', 'gt:0'],
            'leis_setrika' => ['nullable', 'boolean'],
        ]);

        $tahapan = $request->boolean('leis_setrika')
            ? ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'SELESAI']
            : ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];

        $layanan = Layanan::create([
            'nama' => $validated['nama'],
            'basis_harga' => $validated['basis_harga'],
            'kecepatan' => $validated['kecepatan'],
            'tahapan' => $tahapan,
            'aktif' => true,
        ]);

        $this->laundryService->perbaruiTarifLayanan($layanan, (float) $validated['harga_satuan']);

        return redirect()->back()->with('success', "Layanan baru '{$layanan->nama}' beserta tarif awalnya berhasil ditambahkan.");
    }

    public function updateTarif(Request $request, Layanan $layanan)
    {
        $validated = $request->validate([
            'harga_satuan' => ['required', 'numeric', 'gt:0'],
        ]);

        $tarifBaru = $this->laundryService->perbaruiTarifLayanan($layanan, (float) $validated['harga_satuan']);

        return redirect()->back()
            ->with('success', "Versi tarif baru untuk '{$layanan->nama}' (Rp " . number_format((float) $tarifBaru->harga_satuan, 0, ',', '.') . ") telah diaktifkan. Transaksi lama tetap memakai tarif snapshot.");
    }

    public function updateKreditPelanggan(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'kredit_diizinkan' => ['required', 'boolean'],
            'batas_kredit' => ['required', 'numeric', 'min:0'],
        ]);

        $pelanggan->update([
            'kredit_diizinkan' => (bool) $validated['kredit_diizinkan'],
            'batas_kredit' => (float) $validated['batas_kredit'],
        ]);

        return redirect()->back()
            ->with('success', "Kebijakan fasilitas kredit untuk pelanggan '{$pelanggan->nama}' berhasil diperbarui.");
    }

    public function storeVoucher(Request $request)
    {
        $validated = $request->validate([
            'nomor_voucher' => ['required', 'string', 'max:50', 'unique:voucher,nomor_voucher'],
            'nilai' => ['required', 'numeric', 'gt:0'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['required', 'date', 'after:berlaku_mulai'],
        ]);

        Voucher::create([
            'nomor_voucher' => strtoupper(trim($validated['nomor_voucher'])),
            'nilai' => (float) $validated['nilai'],
            'berlaku_mulai' => $validated['berlaku_mulai'],
            'berlaku_sampai' => $validated['berlaku_sampai'],
            'status' => 'AKTIF',
        ]);

        return redirect()->back()
            ->with('success', 'Voucher baru berhasil diterbitkan.');
    }

    public function toggleLayanan(Layanan $layanan)
    {
        $layanan->update(['aktif' => ! $layanan->aktif]);
        $statusTeks = $layanan->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()
            ->with('success', "Layanan '{$layanan->nama}' berhasil {$statusTeks}.");
    }

    public function updatePelanggan(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'telepon' => ['required', 'string', 'max:50'],
            'alamat' => ['required', 'string'],
        ]);

        $pelanggan->update([
            'nama' => trim($validated['nama']),
            'telepon' => trim($validated['telepon']),
            'alamat' => trim($validated['alamat']),
        ]);

        return redirect()->back()
            ->with('success', "Data pelanggan '{$pelanggan->nama}' berhasil diperbarui.");
    }

    public function updateVoucher(Request $request, Voucher $voucher)
    {
        if ($voucher->status === 'DIGUNAKAN') {
            return redirect()->back()->withErrors([
                'voucher' => "Voucher '{$voucher->nomor_voucher}' sudah digunakan dan tidak dapat diubah.",
            ]);
        }

        $validated = $request->validate([
            'nilai' => ['required', 'numeric', 'gt:0'],
            'berlaku_sampai' => ['required', 'date'],
        ]);

        $berlakuSampai = Carbon::parse($validated['berlaku_sampai'])->endOfDay();
        if ($berlakuSampai->lte($voucher->berlaku_mulai)) {
            return redirect()->back()->withErrors([
                'berlaku_sampai' => 'Tanggal berlaku sampai harus setelah tanggal mulai berlaku voucher.',
            ]);
        }

        $voucher->update([
            'nilai' => (float) $validated['nilai'],
            'berlaku_sampai' => $berlakuSampai,
        ]);

        return redirect()->back()
            ->with('success', "Voucher '{$voucher->nomor_voucher}' berhasil diperbarui.");
    }

    public function hapusVoucher(Voucher $voucher)
    {
        if ($voucher->status === 'DIGUNAKAN' || $voucher->penggunaan()->exists()) {
            return redirect()->back()->withErrors([
                'voucher' => "Voucher '{$voucher->nomor_voucher}' sudah pernah digunakan pada transaksi dan tidak boleh dihapus.",
            ]);
        }

        $kode = $voucher->nomor_voucher;
        $voucher->delete();

        return redirect()->back()
            ->with('success', "Voucher '{$kode}' berhasil dihapus.");
    }

    public function storePetugas(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'unique:petugas,username'],
            'password' => ['required', 'string', 'min:6'],
            'peran' => ['required', 'in:PENERIMAAN,PRODUKSI,KURIR,ADMIN'],
        ]);

        $petugas = Petugas::create([
            'nama' => trim($validated['nama']),
            'username' => strtolower(trim($validated['username'])),
            'password' => $validated['password'],
            'peran' => $validated['peran'],
            'aktif' => true,
        ]);

        return redirect()->back()
            ->with('success', "Akun petugas '{$petugas->nama}' ({$petugas->peran}) berhasil ditambahkan.");
    }

    public function togglePetugas(Petugas $petugas)
    {
        if ($petugas->id === Auth::id()) {
            return redirect()->back()->withErrors([
                'petugas' => 'Tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.',
            ]);
        }

        $petugas->update(['aktif' => ! $petugas->aktif]);
        $statusTeks = $petugas->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()
            ->with('success', "Akun petugas '{$petugas->nama}' berhasil {$statusTeks}.");
    }
}
