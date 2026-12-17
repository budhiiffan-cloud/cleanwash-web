<?php

namespace App\Http\Controllers;

use App\Models\DetailPakaian;
use App\Services\LaundryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProduksiController extends Controller
{
    public function __construct(
        protected LaundryService $laundryService
    ) {}

    public function index(Request $request)
    {
        $query = DetailPakaian::with([
            'transaksi.pelanggan',
            'layanan',
            'riwayatProses.petugas',
            'laporanInsiden.kompensasi',
        ])->whereHas('transaksi', fn ($q) => $q->where('status_transaksi', 'AKTIF'))
          ->orderByDesc('id');

        if ($request->filled('status_proses')) {
            $query->where('status_proses', $request->input('status_proses'));
        }

        $detailList = $query->paginate(15)->withQueryString();

        return view('produksi.index', compact('detailList'));
    }

    public function perbaruiTahap(Request $request, DetailPakaian $detail)
    {
        $validated = $request->validate([
            'status_target' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $detailBaru = $this->laundryService->perbaruiStatusProses(
            $detail,
            $validated['status_target'] ?? null,
            $validated['catatan'] ?? null,
            Auth::id()
        );

        return redirect()->back()
            ->with('success', "Status cucian '{$detailBaru->jenis_pakaian}' berhasil diubah menjadi {$detailBaru->status_proses}.");
    }

    public function laporkanInsiden(Request $request, DetailPakaian $detail)
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:RUSAK,HILANG'],
            'keterangan' => ['required', 'string'],
            'usulan_nominal' => ['required', 'numeric', 'min:0'],
            'penyelesaian_langsung' => ['nullable', 'in:POTONG_TAGIHAN,TUNAI,TUNGGU_ADMIN'],
        ]);

        $laporan = $this->laundryService->laporkanInsiden(
            $detail,
            $validated['jenis'],
            $validated['keterangan'],
            (float) $validated['usulan_nominal'],
            Auth::id()
        );

        $cara = $validated['penyelesaian_langsung'] ?? 'TUNGGU_ADMIN';
        if (Auth::user()?->peran === 'ADMIN' && in_array($cara, ['POTONG_TAGIHAN', 'TUNAI'], true)) {
            $this->laundryService->setujuiKompensasi(
                $laporan,
                (float) $validated['usulan_nominal'],
                $cara,
                'Kompensasi ' . $validated['jenis'] . ' diselesaikan langsung oleh Admin',
                'Disetujui pada saat pelaporan',
                Auth::id()
            );

            return redirect()->back()
                ->with('success', "Insiden {$validated['jenis']} dicatat & Kompensasi Rp " . number_format((float) $validated['usulan_nominal'], 0, ',', '.') . " ({$cara}) langsung diterapkan!");
        }

        return redirect()->back()
            ->with('success', "Laporan insiden ({$validated['jenis']}) untuk '{$detail->jenis_pakaian}' berhasil disimpan.");
    }
}
