<?php

namespace App\Http\Controllers;

use App\Models\LaporanInsiden;
use App\Models\TransaksiLaundry;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $peran = auth()->user()?->peran;
        if ($peran === 'KURIR') {
            return redirect()->route('pengantaran.index');
        }
        if ($peran === 'PRODUKSI') {
            return redirect()->route('produksi.index');
        }

        $transaksiTerbaru = TransaksiLaundry::with([
            'pelanggan',
            'detailPakaian.layanan',
            'detailPakaian.laporanInsiden.kompensasi',
            'pembayaran',
            'penggunaanVoucher',
        ])->orderByDesc('tanggal_terima')->limit(10)->get();

        // Gabungkan seluruh hitungan KPI & keuangan dalam 1 query CTE tunggal agar hemat round-trip ke Supabase
        $counts = DB::selectOne("
            WITH pembayaran_agg AS (
                SELECT
                    id_transaksi,
                    SUM(CASE WHEN jenis IN ('DP', 'PELUNASAN') THEN nominal ELSE 0 END) AS masuk,
                    SUM(CASE WHEN jenis = 'PENGEMBALIAN' THEN nominal ELSE 0 END) AS keluar
                FROM pembayaran
                GROUP BY id_transaksi
            ),
            kompensasi_agg AS (
                SELECT
                    dp.id_transaksi,
                    SUM(k.nominal) AS potong_tagihan
                FROM detail_pakaian dp
                JOIN laporan_insiden li ON li.id_detail = dp.id
                JOIN kompensasi k ON k.id_laporan = li.id
                WHERE li.status = 'DISETUJUI' AND k.penyelesaian = 'POTONG_TAGIHAN'
                GROUP BY dp.id_transaksi
            ),
            trx_agg AS (
                SELECT
                    COUNT(*) FILTER (WHERE tl.status_transaksi = 'AKTIF') AS transaksi_aktif,
                    COUNT(*) FILTER (WHERE tl.status_transaksi = 'SELESAI') AS transaksi_selesai,
                    COALESCE(SUM(CASE WHEN tl.status_transaksi != 'DIBATALKAN'
                        THEN GREATEST(0, COALESCE(pa.masuk, 0) - COALESCE(pa.keluar, 0))
                        ELSE 0 END), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN tl.status_transaksi != 'DIBATALKAN'
                        THEN GREATEST(0, ROUND(tl.total_tagihan - COALESCE(ka.potong_tagihan, 0) - GREATEST(0, COALESCE(pa.masuk, 0) - COALESCE(pa.keluar, 0)), 2))
                        ELSE 0 END), 0) AS total_piutang
                FROM transaksi_laundry tl
                LEFT JOIN pembayaran_agg pa ON pa.id_transaksi = tl.id
                LEFT JOIN kompensasi_agg ka ON ka.id_transaksi = tl.id
            )
            SELECT
                ta.transaksi_aktif,
                ta.transaksi_selesai,
                ta.total_pendapatan,
                ta.total_piutang,
                (SELECT COUNT(*) FROM detail_pakaian dp JOIN transaksi_laundry tl ON tl.id = dp.id_transaksi WHERE tl.status_transaksi = 'AKTIF' AND dp.status_proses NOT IN ('SELESAI', 'HILANG')) AS detail_diproses,
                (SELECT COUNT(*) FROM pengantaran WHERE status IN ('MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN')) AS pengantaran_aktif,
                (SELECT COUNT(*) FROM voucher WHERE status = 'AKTIF' AND berlaku_sampai >= now()) AS voucher_aktif,
                (SELECT COUNT(*) FROM pelanggan) AS total_pelanggan
            FROM trx_agg ta
        ");

        $insidenMenunggu = LaporanInsiden::with(['detail.transaksi.pelanggan', 'petugas'])
            ->where('status', 'DIAJUKAN')
            ->orderByDesc('tanggal')
            ->get();

        $statistik = [
            'transaksi_aktif' => (int) ($counts->transaksi_aktif ?? 0),
            'transaksi_selesai' => (int) ($counts->transaksi_selesai ?? 0),
            'detail_diproses' => (int) ($counts->detail_diproses ?? 0),
            'insiden_menunggu' => $insidenMenunggu->count(),
            'pengantaran_aktif' => (int) ($counts->pengantaran_aktif ?? 0),
            'voucher_aktif' => (int) ($counts->voucher_aktif ?? 0),
            'total_pendapatan' => (float) ($counts->total_pendapatan ?? 0),
            'total_piutang' => (float) ($counts->total_piutang ?? 0),
            'total_pelanggan' => (int) ($counts->total_pelanggan ?? 0),
        ];

        return view('dashboard', compact('statistik', 'transaksiTerbaru', 'insidenMenunggu'));
    }
}
