<?php

namespace App\Http\Controllers;

use App\Models\DetailPakaian;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\RiwayatProses;
use App\Models\TransaksiLaundry;
use App\Models\Voucher;
use App\Services\LaundryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function __construct(
        protected LaundryService $laundryService
    ) {}

    public function index(Request $request)
    {
        $query = TransaksiLaundry::with([
            'pelanggan',
            'petugasTerima',
            'detailPakaian.layanan',
            'detailPakaian.laporanInsiden.kompensasi',
            'pembayaran',
            'penggunaanVoucher',
        ])->orderByDesc('tanggal_terima');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_nota', 'ilike', "%{$q}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'ilike', "%{$q}%")->orWhere('telepon', 'ilike', "%{$q}%"));
            });
        }

        if ($request->filled('status_transaksi')) {
            $query->where('status_transaksi', $request->input('status_transaksi'));
        }

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', $request->input('status_pembayaran'));
        }

        $transaksiList = $query->paginate(15)->withQueryString();

        return view('transaksi.index', compact('transaksiList'));
    }

    public function create()
    {
        $pelangganList = Pelanggan::orderBy('nama')->get();
        $layananList = Layanan::with('tarifLayanan')->where('aktif', true)->orderBy('nama')->get();
        $voucherList = Voucher::orderByDesc('created_at')->get();

        return view('transaksi.create', compact('pelangganList', 'layananList', 'voucherList'));
    }

    public function store(Request $request)
    {
        if ($request->input('mode_pelanggan') === 'baru') {
            $request->validate([
                'pelanggan_baru_nama' => ['required', 'string', 'max:150'],
                'pelanggan_baru_telepon' => ['required', 'string', 'max:50'],
                'pelanggan_baru_alamat' => ['required', 'string'],
                'pelanggan_baru_lat' => ['nullable', 'numeric'],
                'pelanggan_baru_lng' => ['nullable', 'numeric'],
            ]);

            $pelangganBaru = Pelanggan::create([
                'nama' => $request->input('pelanggan_baru_nama'),
                'telepon' => $request->input('pelanggan_baru_telepon'),
                'alamat' => $request->input('pelanggan_baru_alamat'),
                'latitude' => (float) ($request->input('pelanggan_baru_lat') ?: -7.8166),
                'longitude' => (float) ($request->input('pelanggan_baru_lng') ?: 112.0114),
                'kredit_diizinkan' => false,
                'batas_kredit' => 0,
            ]);

            $request->merge(['id_pelanggan' => $pelangganBaru->id]);
        }

        $validated = $request->validate([
            'id_pelanggan' => ['required', 'exists:pelanggan,id'],
            'cara_penerimaan' => ['required', 'in:LANGSUNG,ANTAR_JEMPUT'],
            'nomor_voucher' => ['nullable', 'string'],
            'lanjut_tanpa_voucher' => ['nullable', 'boolean'],
            'nominal_dp' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['nullable', 'string'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id_layanan' => ['required', 'exists:layanan,id'],
            'details.*.jenis_pakaian' => ['required', 'string'],
            'details.*.kuantitas' => ['required', 'numeric', 'gt:0'],
            'details.*.catatan' => ['nullable', 'string'],
        ]);

        $hasil = $this->laundryService->buatTransaksi($validated, Auth::id());
        $transaksi = $hasil['transaksi'];

        $pesan = "Transaksi {$transaksi->nomor_nota} berhasil disimpan.";
        if (! empty($hasil['peringatan_voucher'])) {
            $pesan .= ' Catatan: ' . $hasil['peringatan_voucher'];
        }

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', $pesan);
    }

    public function show(TransaksiLaundry $transaksi)
    {
        $transaksi->load([
            'pelanggan',
            'petugasTerima',
            'detailPakaian.layanan',
            'detailPakaian.riwayatProses.petugas',
            'detailPakaian.laporanInsiden.kompensasi',
            'detailPakaian.laporanInsiden.petugas',
            'detailPakaian.laporanInsiden.penyetuju',
            'pembayaran.petugas',
            'penggunaanVoucher.voucher',
            'detailPengantaran.pengantaran.kurir',
            'detailPengantaran.upayaSebelumnya',
        ]);

        $layananList = Layanan::with('tarifLayanan')->where('aktif', true)->orderBy('nama')->get();

        return view('transaksi.show', compact('transaksi', 'layananList'));
    }

    public function nota(TransaksiLaundry $transaksi)
    {
        $transaksi->load([
            'pelanggan',
            'petugasTerima',
            'detailPakaian.layanan',
            'detailPakaian.laporanInsiden.kompensasi',
            'pembayaran.petugas',
            'penggunaanVoucher.voucher',
        ]);

        return view('transaksi.nota', compact('transaksi'));
    }

    /**
     * Aksi 1-klik menyelesaikan seluruh tahapan produksi pakaian (kecuali yang berstatus HILANG)
     */
    public function selesaikanSemuaProduksi(TransaksiLaundry $transaksi)
    {
        DB::transaction(function () use ($transaksi) {
            foreach ($transaksi->detailPakaian as $detail) {
                if (! in_array($detail->status_proses, ['SELESAI', 'HILANG'], true)) {
                    $statusLama = $detail->status_proses;
                    $detail->update(['status_proses' => 'SELESAI']);

                    RiwayatProses::create([
                        'id_detail' => $detail->id,
                        'waktu' => now(),
                        'id_petugas' => Auth::id(),
                        'status_lama' => $statusLama,
                        'status_baru' => 'SELESAI',
                        'catatan_perubahan' => 'Diselesaikan cepat (Semua tahapan produksi tuntas)',
                    ]);
                }
            }
        });

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Seluruh pakaian pada transaksi ini telah ditandai SELESAI dan siap diambil pelanggan.');
    }

    public function catatPembayaran(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0'],
            'jenis' => ['required', 'in:DP,PELUNASAN,PENGEMBALIAN'],
            'metode' => ['required', 'string'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $this->laundryService->catatPembayaran(
            $transaksi,
            (float) $validated['nominal'],
            $validated['jenis'],
            $validated['metode'],
            $validated['keterangan'] ?? null,
            Auth::id()
        );

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Data pembayaran berhasil dicatat dan sisa tagihan telah diperbarui.');
    }

    public function serahkanPakaian(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'nominal_pelunasan' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['nullable', 'string'],
            'gunakan_kredit' => ['nullable', 'boolean'],
        ]);

        $this->laundryService->serahkanPakaian(
            $transaksi,
            $request->boolean('gunakan_kredit'),
            (float) ($validated['nominal_pelunasan'] ?? 0),
            $validated['metode_pembayaran'] ?? 'TUNAI',
            Auth::id()
        );

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Pakaian telah berhasil diserahkan kepada pelanggan.');
    }

    public function timbangUlang(Request $request, DetailPakaian $detail)
    {
        $validated = $request->validate([
            'berat_final' => ['required', 'numeric', 'gt:0'],
            'alasan_timbang_ulang' => ['required', 'string', 'max:255'],
        ]);

        $transaksi = $this->laundryService->timbangUlangDetail(
            $detail,
            (float) $validated['berat_final'],
            $validated['alasan_timbang_ulang'],
            Auth::id()
        );

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Berat final hasil penimbangan ulang berhasil disimpan dan tagihan telah disesuaikan.');
    }

    public function ubahLayanan(Request $request, DetailPakaian $detail)
    {
        $validated = $request->validate([
            'id_layanan_baru' => ['required', 'exists:layanan,id'],
            'selisih_biaya' => ['required', 'numeric'],
            'catatan_admin' => ['required', 'string'],
        ]);

        $transaksi = $this->laundryService->ubahLayananDetail(
            $detail,
            (int) $validated['id_layanan_baru'],
            (float) $validated['selisih_biaya'],
            $validated['catatan_admin'],
            Auth::id()
        );

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Perubahan layanan setelah proses dimulai berhasil disetujui dan dicatat ke riwayat.');
    }

    public function batalkan(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'biaya_pembatalan' => ['required', 'numeric', 'min:0'],
            'alasan_pembatalan' => ['required', 'string'],
        ]);

        $this->laundryService->batalkanTransaksi(
            $transaksi,
            (float) $validated['biaya_pembatalan'],
            $validated['alasan_pembatalan'],
            Auth::id()
        );

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Transaksi berhasil dibatalkan dengan tetap menyimpan jejak riwayat, nota, dan pembayaran.');
    }
}
