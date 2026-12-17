<?php

namespace App\Http\Controllers;

use App\Models\DetailPengantaran;
use App\Models\Pengantaran;
use App\Models\Petugas;
use App\Services\LaundryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class KurirApiController extends Controller
{
    public function __construct(
        protected LaundryService $laundryService
    ) {}

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $petugas = Petugas::where('username', $request->input('username'))
            ->where('aktif', true)
            ->first();

        if (! $petugas || ! Hash::check($request->input('password'), $petugas->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau password kurir tidak valid.',
            ], 401)->header('Access-Control-Allow-Origin', '*');
        }

        if (! in_array($petugas->peran, ['KURIR', 'ADMIN'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak memiliki akses aplikasi kurir.',
            ], 403)->header('Access-Control-Allow-Origin', '*');
        }

        return response()->json([
            'success' => true,
            'kurir' => [
                'id' => $petugas->id,
                'nama' => $petugas->nama,
                'username' => $petugas->username,
                'peran' => $petugas->peran,
            ],
        ])->header('Access-Control-Allow-Origin', '*');
    }

    public function daftarPengantaran(Request $request)
    {
        $query = Pengantaran::with([
            'kurir',
            'detailPengantaran.transaksi.pelanggan',
            'detailPengantaran.transaksi.detailPakaian.layanan',
            'detailPengantaran.transaksi.pembayaran',
            'detailPengantaran.transaksi.detailPakaian.laporanInsiden.kompensasi',
        ])->orderByDesc('jadwal');

        if ($request->filled('id_kurir')) {
            $query->where('id_kurir', $request->input('id_kurir'));
        }

        $list = $query->get()->map(function (Pengantaran $p) {
            return [
                'id' => $p->id,
                'id_kurir' => $p->id_kurir,
                'nama_kurir' => $p->kurir?->nama ?? '-',
                'jadwal' => $p->jadwal->format('d M Y H:i'),
                'status_perjalanan' => $p->status,
                'catatan' => $p->catatan,
                'outlet' => [
                    'nama' => 'Outlet CleanWash Kediri',
                    'alamat' => 'Jl. Brawijaya No. 10, Kota Kediri',
                    'latitude' => -7.8166,
                    'longitude' => 112.0114,
                ],
                'items' => $p->detailPengantaran->map(function (DetailPengantaran $d) {
                    $trx = $d->transaksi;
                    return [
                        'id_detail_antar' => $d->id,
                        'id_transaksi' => $d->id_transaksi,
                        'nomor_nota' => $trx->nomor_nota,
                        'pelanggan_nama' => $trx->pelanggan->nama,
                        'pelanggan_telepon' => $trx->pelanggan->telepon,
                        'alamat_snapshot' => $d->alamat_snapshot,
                        'latitude' => (float) ($d->latitude ?? $trx->pelanggan->latitude ?? -7.8166),
                        'longitude' => (float) ($d->longitude ?? $trx->pelanggan->longitude ?? 112.0114),
                        'status_item' => $d->status_item,
                        'alasan_gagal' => $d->alasan_gagal,
                        'penerima_paket' => $d->penerima_paket,
                        'nominal_cod_diterima' => (float) ($d->nominal_cod_diterima ?? 0),
                        'diterima_pada' => $d->diterima_pada?->format('d M Y H:i'),
                        'id_upaya_sebelumnya' => $d->id_upaya_sebelumnya,
                        'total_tagihan' => (float) $trx->total_tagihan,
                        'sisa_tagihan' => (float) $trx->sisaTagihan(),
                        'status_pembayaran' => $trx->status_pembayaran,
                        'kredit_diizinkan' => (bool) $trx->pelanggan->kredit_diizinkan,
                        'batas_kredit' => (float) $trx->pelanggan->batas_kredit,
                        'rincian_pakaian' => $trx->detailPakaian->map(fn ($item) => $item->jenis_pakaian . ' (' . $item->layanan->nama . ')')->values(),
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'outlet' => [
                'nama' => 'Outlet CleanWash Kediri',
                'latitude' => -7.8166,
                'longitude' => 112.0114,
            ],
            'data' => $list,
        ])->header('Access-Control-Allow-Origin', '*');
    }

    public function updateStatusItem(Request $request, DetailPengantaran $detailAntar)
    {
        $validated = $request->validate([
            'status_item' => ['required', 'in:MENUNGGU,DIAMBIL,DALAM_PERJALANAN,DITERIMA,GAGAL'],
            'alasan_gagal' => ['nullable', 'string'],
            'nominal_cod' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['nullable', 'string'],
            'penerima_paket' => ['nullable', 'string', 'max:255'],
            'gunakan_kredit' => ['nullable', 'boolean'],
        ]);

        try {
            $pengantaran = DB::transaction(function () use ($detailAntar, $validated) {
                $penerima = ! empty($validated['penerima_paket'])
                    ? trim($validated['penerima_paket'])
                    : 'Diterima langsung oleh pelanggan';
                $nominalCod = (float) ($validated['nominal_cod'] ?? 0);

                // Jika kurir menerima pembayaran COD saat menyerahkan paket (DITERIMA)
                if ($validated['status_item'] === 'DITERIMA' && $nominalCod > 0) {
                    $this->laundryService->catatPembayaran(
                        $detailAntar->transaksi,
                        $nominalCod,
                        'PELUNASAN',
                        $validated['metode_pembayaran'] ?? 'TUNAI',
                        "Pelunasan COD diterima oleh Kurir saat pengantaran (Penerima: {$penerima})",
                        $detailAntar->pengantaran->id_kurir
                    );
                }

                $pengantaran = $this->laundryService->perbaruiStatusItemPengantaran(
                    $detailAntar,
                    $validated['status_item'],
                    $validated['alasan_gagal'] ?? null
                );

                if ($validated['status_item'] === 'DITERIMA') {
                    $detailAntar->update([
                        'penerima_paket' => $penerima,
                        'nominal_cod_diterima' => $nominalCod,
                    ]);
                }

                return $pengantaran;
            });

            return response()->json([
                'success' => true,
                'message' => "Status paket {$detailAntar->transaksi->nomor_nota} berhasil diperbarui ke {$validated['status_item']}.",
                'status_perjalanan' => $pengantaran->status,
            ])->header('Access-Control-Allow-Origin', '*');
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Validasi gagal.',
            ], 422)->header('Access-Control-Allow-Origin', '*');
        }
    }
}
