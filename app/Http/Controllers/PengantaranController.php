<?php

namespace App\Http\Controllers;

use App\Models\DetailPengantaran;
use App\Models\Pengantaran;
use App\Models\Petugas;
use App\Models\TransaksiLaundry;
use App\Services\LaundryService;
use Illuminate\Http\Request;

class PengantaranController extends Controller
{
    public function __construct(
        protected LaundryService $laundryService
    ) {}

    public function index()
    {
        $pengantaranList = Pengantaran::with([
            'kurir',
            'detailPengantaran.transaksi.pelanggan',
            'detailPengantaran.transaksi.pembayaran',
            'detailPengantaran.upayaSebelumnya',
            'detailPengantaran.upayaBerikutnya',
        ])->orderByDesc('jadwal')->paginate(10)->withQueryString();

        $bisaKelolaJadwal = auth()->user()?->cekHakAkses('PENERIMAAN') ?? false;

        $kurirList = $bisaKelolaJadwal
            ? Petugas::where('peran', 'KURIR')->where('aktif', true)->orderBy('nama')->get()
            : collect();

        // Transaksi aktif yang siap diantar (produksi sudah selesai, belum diserahkan, dan tidak sedang diantar)
        $transaksiSiapAntar = $bisaKelolaJadwal
            ? TransaksiLaundry::with([
                'pelanggan',
                'detailPakaian.laporanInsiden.kompensasi',
                'pembayaran',
                'detailPengantaran',
            ])
                ->where('status_transaksi', 'AKTIF')
                ->whereNull('diserahkan_pada')
                ->orderByDesc('tanggal_terima')
                ->get()
                ->filter(function (TransaksiLaundry $t) {
                    // Hanya tampilkan jika produksi sudah 100% tuntas, belum selesai diserahkan, dan tidak sedang aktif diantar
                    return ! $t->sudahDiterimaAtauSelesai() && ! $t->punyaPengantaranAktif() && $t->semuaDetailTuntas();
                })
            : collect();

        return view('pengantaran.index', compact('pengantaranList', 'kurirList', 'transaksiSiapAntar'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_kurir' => ['required', 'exists:petugas,id'],
            'jadwal' => ['nullable', 'date'],
            'id_transaksi' => ['required', 'array', 'min:1'],
            'id_transaksi.*' => ['required', 'exists:transaksi_laundry,id'],
            'catatan' => ['nullable', 'string'],
        ]);

        $jadwal = ! empty($validated['jadwal']) ? $validated['jadwal'] : now()->toDateTimeString();

        $pengantaran = $this->laundryService->jadwalkanPengantaran(
            (int) $validated['id_kurir'],
            $jadwal,
            $validated['id_transaksi'],
            $validated['catatan'] ?? null
        );

        return redirect()->route('pengantaran.index')
            ->with('success', 'Jadwal pengantaran #' . $pengantaran->id . ' berhasil dibuat dengan ' . count($validated['id_transaksi']) . ' paket transaksi.');
    }

    public function updateItem(Request $request, DetailPengantaran $detailAntar)
    {
        $validated = $request->validate([
            'status_item' => ['required', 'in:MENUNGGU,DIAMBIL,DALAM_PERJALANAN,DITERIMA,GAGAL'],
            'alasan_gagal' => ['nullable', 'string'],
        ]);

        $pengantaran = $this->laundryService->perbaruiStatusItemPengantaran(
            $detailAntar,
            $validated['status_item'],
            $validated['alasan_gagal'] ?? null
        );

        return redirect()->back()
            ->with('success', "Status paket Nota {$detailAntar->transaksi->nomor_nota} diperbarui ke {$validated['status_item']} (Status Perjalanan: {$pengantaran->status}).");
    }

    public function updateKoordinat(Request $request, DetailPengantaran $detailAntar)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
        ]);

        $detailAntar->update([
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ]);

        if ($detailAntar->transaksi && $detailAntar->transaksi->pelanggan) {
            $detailAntar->transaksi->pelanggan->update([
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
            ]);
        }

        return redirect()->back()
            ->with('success', "Titik koordinat lokasi pengiriman untuk {$detailAntar->transaksi->pelanggan->nama} berhasil diperbarui ke ({$validated['latitude']}, {$validated['longitude']}).");
    }

    public function jadwalkanUlang(Request $request, DetailPengantaran $detailAntar)
    {
        $validated = $request->validate([
            'id_kurir' => ['required', 'exists:petugas,id'],
            'jadwal' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        $pengantaranBaru = $this->laundryService->jadwalkanPengantaran(
            (int) $validated['id_kurir'],
            $validated['jadwal'],
            [$detailAntar->id_transaksi],
            $validated['catatan'] ?: "Penjadwalan ulang dari upaya pengantaran #{$detailAntar->id} yang gagal ({$detailAntar->alasan_gagal})",
            $detailAntar->id
        );

        return redirect()->route('pengantaran.index')
            ->with('success', "Upaya pengantaran ulang berhasil dijadwalkan (Perjalanan #{$pengantaranBaru->id}) dengan menyimpan referensi upaya sebelumnya #{$detailAntar->id}.");
    }

    public function terimaSetoranKasir(Pengantaran $pengantaran)
    {
        $pengantaran->update([
            'setoran_kasir_diterima' => true,
            'waktu_setoran_kasir' => now(),
        ]);

        $total = $pengantaran->totalCodTerkumpul();

        return redirect()->back()
            ->with('success', "Setoran fisik uang tunai COD untuk Perjalanan #{$pengantaran->id} dari Kurir {$pengantaran->kurir->nama} sebesar Rp" . number_format($total, 0, ',', '.') . " telah berhasil diterima kasir outlet.");
    }
}
