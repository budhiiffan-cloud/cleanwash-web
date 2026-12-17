<?php

namespace App\Services;

use App\Models\DetailPakaian;
use App\Models\DetailPengantaran;
use App\Models\Kompensasi;
use App\Models\LaporanInsiden;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengantaran;
use App\Models\PenggunaanVoucher;
use App\Models\RiwayatProses;
use App\Models\TarifLayanan;
use App\Models\TransaksiLaundry;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaundryService
{
    public const OUTLET_LAT = -7.8166;
    public const OUTLET_LNG = 112.0114;
    public const ONGKIR_GRATIS_MAKS_KM = 2.0;
    public const ONGKIR_TARIF_PER_KM = 3000.0;

    /**
     * Hitung jarak garis lurus (Haversine) dari Outlet ke titik koordinat pelanggan (dalam KM)
     */
    public function hitungJarakKm(?float $lat, ?float $lng): float
    {
        if ($lat === null || $lng === null) {
            return 0.0;
        }

        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat - self::OUTLET_LAT);
        $dLng = deg2rad($lng - self::OUTLET_LNG);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad(self::OUTLET_LAT)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 2);
    }

    /**
     * Hitung biaya ongkir: gratis <= 2 km, lebih dari 2 km dikenakan Rp 3.000 per km (pembulatan ke atas)
     */
    public function hitungBiayaOngkir(string $caraPenerimaan, float $jarakKm): float
    {
        if ($caraPenerimaan !== 'ANTAR_JEMPUT' || $jarakKm <= self::ONGKIR_GRATIS_MAKS_KM) {
            return 0.0;
        }

        return (float) (ceil($jarakKm - self::ONGKIR_GRATIS_MAKS_KM) * self::ONGKIR_TARIF_PER_KM);
    }

    /**
     * Hasilkan nomor nota unik (contoh: CW-20261118-004)
     */
    public function buatNomorNota(): string
    {
        $prefix = 'CW-' . now()->format('Ymd') . '-';
        $terakhir = TransaksiLaundry::where('nomor_nota', 'like', $prefix . '%')
            ->orderByDesc('nomor_nota')
            ->lockForUpdate()
            ->value('nomor_nota');

        $urut = 1;
        if ($terakhir && preg_match('/-(\d+)$/', $terakhir, $m)) {
            $urut = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Skenario Wajib Bagian 1: Catat transaksi, hitung harga, terapkan voucher (atomik), dan uang muka
     */
    public function buatTransaksi(array $data, int $idPetugas): array
    {
        return DB::transaction(function () use ($data, $idPetugas) {
            $peringatanVoucher = null;
            $voucherValid = null;

            // Validasi Voucher terlebih dahulu jika diajukan (Kondisi Khusus #3)
            if (! empty($data['nomor_voucher'])) {
                $kode = strtoupper(trim($data['nomor_voucher']));
                $voucher = Voucher::where('nomor_voucher', $kode)->lockForUpdate()->first();

                if (! $voucher) {
                    if (! empty($data['lanjut_tanpa_voucher'])) {
                        $peringatanVoucher = "Voucher {$kode} tidak ditemukan; transaksi dilanjutkan tanpa potongan voucher.";
                    } else {
                        throw ValidationException::withMessages([
                            'nomor_voucher' => "Voucher '{$kode}' tidak ditemukan.",
                        ]);
                    }
                } elseif (! $voucher->validPada(now())) {
                    $alasan = $voucher->alasanTidakValid(now());
                    if (! empty($data['lanjut_tanpa_voucher'])) {
                        $peringatanVoucher = "Voucher {$kode} ditolak ({$alasan}); transaksi dilanjutkan tanpa voucher.";
                    } else {
                        throw ValidationException::withMessages([
                            'nomor_voucher' => "Voucher '{$kode}' ditolak: {$alasan}",
                        ]);
                    }
                } else {
                    $voucherValid = $voucher;
                }
            }

            $pelanggan = Pelanggan::findOrFail($data['id_pelanggan']);
            $caraPenerimaan = $data['cara_penerimaan'] ?? 'LANGSUNG';
            $jarakKm = $caraPenerimaan === 'ANTAR_JEMPUT'
                ? $this->hitungJarakKm($pelanggan->latitude, $pelanggan->longitude)
                : 0.0;
            $biayaOngkir = $this->hitungBiayaOngkir($caraPenerimaan, $jarakKm);

            $transaksi = TransaksiLaundry::create([
                'nomor_nota' => $this->buatNomorNota(),
                'id_pelanggan' => $pelanggan->id,
                'id_petugas_terima' => $idPetugas,
                'cara_penerimaan' => $caraPenerimaan,
                'tanggal_terima' => $data['tanggal_terima'] ?? now(),
                'status_transaksi' => 'AKTIF',
                'subtotal' => 0,
                'potongan' => 0,
                'jarak_km' => $jarakKm,
                'biaya_ongkir' => $biayaOngkir,
                'total_tagihan' => $biayaOngkir,
                'status_pembayaran' => 'BELUM_BAYAR',
            ]);

            $subtotalTransaksi = 0.0;

            foreach ($data['details'] as $idx => $item) {
                $layanan = Layanan::with('tarifLayanan')->findOrFail($item['id_layanan']);
                $tarifAktif = $layanan->tarifAktifPada($transaksi->tanggal_terima);

                if (! $tarifAktif) {
                    throw ValidationException::withMessages([
                        "details.{$idx}.id_layanan" => "Layanan {$layanan->nama} belum memiliki tarif aktif.",
                    ]);
                }

                $hargaSnapshot = (float) $tarifAktif->harga_satuan;
                $satuanSnapshot = $layanan->basis_harga;

                $kuantitas = (float) ($item['kuantitas'] ?? 0);
                if ($kuantitas <= 0) {
                    throw ValidationException::withMessages([
                        "details.{$idx}.kuantitas" => 'Berat atau jumlah harus lebih dari nol.',
                    ]);
                }

                $subtotalDetail = round($kuantitas * $hargaSnapshot, 2);
                $subtotalTransaksi += $subtotalDetail;

                $detail = DetailPakaian::create([
                    'id_transaksi' => $transaksi->id,
                    'id_layanan' => $layanan->id,
                    'jenis_pakaian' => $item['jenis_pakaian'],
                    'catatan' => $item['catatan'] ?? null,
                    'berat_awal' => $satuanSnapshot === 'KG' ? $kuantitas : null,
                    'berat_final' => $satuanSnapshot === 'KG' ? $kuantitas : null,
                    'jumlah' => $satuanSnapshot === 'ITEM' ? (int) round($kuantitas) : null,
                    'satuan_snapshot' => $satuanSnapshot,
                    'tarif_snapshot' => $hargaSnapshot,
                    'biaya_tambahan_perubahan' => 0,
                    'subtotal' => $subtotalDetail,
                    'status_proses' => 'DITERIMA',
                ]);

                RiwayatProses::create([
                    'id_detail' => $detail->id,
                    'waktu' => now(),
                    'id_petugas' => $idPetugas,
                    'status_lama' => null,
                    'status_baru' => 'DITERIMA',
                    'catatan_perubahan' => 'Penerimaan awal (' . ($satuanSnapshot === 'KG' ? "{$kuantitas} KG" : ((int) round($kuantitas)) . ' ITEM') . ' @ Rp' . number_format($hargaSnapshot, 0, ',', '.') . ')',
                ]);
            }

            // Terapkan voucher secara atomik jika valid
            $potongan = 0.0;
            if ($voucherValid) {
                $potongan = min((float) $voucherValid->nilai, $subtotalTransaksi);
                $voucherValid->update(['status' => 'DIGUNAKAN']);

                PenggunaanVoucher::create([
                    'id_transaksi' => $transaksi->id,
                    'nomor_voucher' => $voucherValid->nomor_voucher,
                    'digunakan_pada' => now(),
                    'potongan_diterapkan' => $potongan,
                ]);
            }

            $totalTagihan = max(0.0, round($subtotalTransaksi - $potongan + $biayaOngkir, 2));
            $transaksi->update([
                'subtotal' => $subtotalTransaksi,
                'potongan' => $potongan,
                'jarak_km' => $jarakKm,
                'biaya_ongkir' => $biayaOngkir,
                'total_tagihan' => $totalTagihan,
            ]);

            // Catat Uang Muka (DP) opsional
            $nominalDp = (float) ($data['nominal_dp'] ?? 0);
            if ($nominalDp > 0) {
                $jenisBayar = $nominalDp >= $totalTagihan ? 'PELUNASAN' : 'DP';
                $bayarDiterima = min($nominalDp, $totalTagihan);

                if ($bayarDiterima > 0) {
                    Pembayaran::create([
                        'id_transaksi' => $transaksi->id,
                        'id_petugas' => $idPetugas,
                        'tanggal' => now(),
                        'jenis' => $jenisBayar,
                        'metode' => $data['metode_pembayaran'] ?? 'TUNAI',
                        'nominal' => $bayarDiterima,
                        'keterangan' => $jenisBayar === 'DP' ? 'Uang muka (DP) saat penerimaan' : 'Pelunasan langsung saat penerimaan',
                    ]);
                }
            }

            $this->sinkronkanTagihan($transaksi->fresh(['detailPakaian.laporanInsiden.kompensasi', 'pembayaran', 'penggunaanVoucher.voucher']));

            return [
                'transaksi' => $transaksi->fresh(['pelanggan', 'detailPakaian.layanan', 'pembayaran', 'penggunaanVoucher']),
                'peringatan_voucher' => $peringatanVoucher,
            ];
        });
    }

    /**
     * Sinkronisasi ulang subtotal, potongan voucher, total jasa, dan status pembayaran
     */
    public function sinkronkanTagihan(TransaksiLaundry $transaksi): TransaksiLaundry
    {
        $transaksi->loadMissing(['detailPakaian.laporanInsiden.kompensasi', 'pembayaran', 'penggunaanVoucher.voucher']);

        $subtotalBaru = round((float) $transaksi->detailPakaian->sum('subtotal'), 2);
        $potonganBaru = 0.0;

        if ($transaksi->penggunaanVoucher && $transaksi->penggunaanVoucher->voucher) {
            $nilaiVoucher = (float) $transaksi->penggunaanVoucher->voucher->nilai;
            $potonganBaru = min($nilaiVoucher, $subtotalBaru);
            $transaksi->penggunaanVoucher->update([
                'potongan_diterapkan' => $potonganBaru,
            ]);
        }

        $biayaOngkir = round((float) ($transaksi->biaya_ongkir ?? 0), 2);
        $totalTagihanBaru = max(0.0, round($subtotalBaru - $potonganBaru + $biayaOngkir, 2));
        $transaksi->subtotal = $subtotalBaru;
        $transaksi->potongan = $potonganBaru;
        $transaksi->total_tagihan = $totalTagihanBaru;

        $sisa = $transaksi->sisaTagihan();
        $totalDibayar = $transaksi->totalDibayarBersih();
        $kompensasiPotong = $transaksi->totalKompensasiPotongTagihan();

        // Jika diambil dengan kredit dan masih ada sisa tagihan, jangan ubah menjadi LUNAS
        if ($sisa <= 0 && ($totalTagihanBaru > 0 || $kompensasiPotong > 0 || $totalDibayar > 0)) {
            $statusBayar = 'LUNAS';
        } elseif ($totalDibayar > 0 || $kompensasiPotong > 0) {
            $statusBayar = 'SEBAGIAN';
        } else {
            $statusBayar = 'BELUM_BAYAR';
        }

        $transaksi->status_pembayaran = $statusBayar;
        $transaksi->save();

        return $transaksi;
    }

    /**
     * Kondisi Khusus #1: Berat berubah setelah penimbangan ulang
     */
    public function timbangUlangDetail(DetailPakaian $detail, float $beratFinalBaru, string $alasan, int $idPetugas): TransaksiLaundry
    {
        return DB::transaction(function () use ($detail, $beratFinalBaru, $alasan, $idPetugas) {
            if ($detail->satuan_snapshot !== 'KG') {
                throw ValidationException::withMessages([
                    'berat_final' => 'Penimbangan ulang hanya berlaku untuk layanan berbasis KG.',
                ]);
            }

            if ($beratFinalBaru <= 0) {
                throw ValidationException::withMessages([
                    'berat_final' => 'Berat final harus lebih dari 0 KG.',
                ]);
            }

            $beratSebelum = (float) ($detail->berat_final ?? $detail->berat_awal);
            $detail->berat_final = $beratFinalBaru;
            $detail->alasan_timbang_ulang = $alasan;
            $detail->subtotal = $detail->hitungSubtotal();
            $detail->save();

            RiwayatProses::create([
                'id_detail' => $detail->id,
                'waktu' => now(),
                'id_petugas' => $idPetugas,
                'status_lama' => $detail->status_proses,
                'status_baru' => $detail->status_proses,
                'catatan_perubahan' => "Penimbangan ulang: berat berubah dari {$beratSebelum} KG menjadi {$beratFinalBaru} KG. Alasan: {$alasan}",
            ]);

            $transaksi = $detail->transaksi()->firstOrFail();

            return $this->sinkronkanTagihan($transaksi);
        });
    }

    /**
     * Kondisi Khusus #2: Perubahan layanan setelah diproses (Disetujui Admin)
     */
    public function ubahLayananDetail(DetailPakaian $detail, int $idLayananBaru, float $selisihBiayaDisepakati, string $catatanAdmin, int $idAdmin): TransaksiLaundry
    {
        return DB::transaction(function () use ($detail, $idLayananBaru, $selisihBiayaDisepakati, $catatanAdmin, $idAdmin) {
            $layananLama = $detail->layanan;
            $tarifLama = (float) $detail->tarif_snapshot;

            $layananBaru = Layanan::with('tarifLayanan')->findOrFail($idLayananBaru);
            $tarifAktifBaru = $layananBaru->tarifAktifPada(now());
            $hargaBaru = $tarifAktifBaru ? (float) $tarifAktifBaru->harga_satuan : $tarifLama;

            // Validasi status proses agar jejak proses yang telah terjadi tetap valid
            $tahapanBaru = $layananBaru->tahapan ?? ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];
            $statusLama = $detail->status_proses;
            $statusSekarang = $statusLama;
            if (! in_array($statusSekarang, $tahapanBaru, true) && $statusSekarang !== 'HILANG') {
                // Jika sedang di DISETRIKA lalu pindah ke layanan tanpa setrika, majukan ke SELESAI
                $statusSekarang = 'SELESAI';
            }

            $detail->id_layanan = $layananBaru->id;
            $detail->tarif_snapshot = $hargaBaru;
            $detail->biaya_tambahan_perubahan = $selisihBiayaDisepakati;
            $detail->status_proses = $statusSekarang;
            $detail->subtotal = $detail->hitungSubtotal();
            $detail->save();

            RiwayatProses::create([
                'id_detail' => $detail->id,
                'waktu' => now(),
                'id_petugas' => $idAdmin,
                'status_lama' => $statusLama,
                'status_baru' => $statusSekarang,
                'catatan_perubahan' => "Perubahan Layanan (Disetujui Admin): dari {$layananLama->nama} (Tarif lama Rp" . number_format($tarifLama, 0, ',', '.') . ") ke {$layananBaru->nama} (Tarif baru Rp" . number_format($hargaBaru, 0, ',', '.') . ", penyesuaian biaya disepakati Rp" . number_format($selisihBiayaDisepakati, 0, ',', '.') . "). Catatan: {$catatanAdmin}",
            ]);

            return $this->sinkronkanTagihan($detail->transaksi()->firstOrFail());
        });
    }

    /**
     * Perbarui proses produksi tiap detail sesuai tahapan layanan
     */
    public function perbaruiStatusProses(DetailPakaian $detail, ?string $statusTarget, ?string $catatan, int $idPetugas): DetailPakaian
    {
        return DB::transaction(function () use ($detail, $statusTarget, $catatan, $idPetugas) {
            $transaksi = $detail->transaksi;
            if ($transaksi->status_transaksi === 'DIBATALKAN') {
                throw ValidationException::withMessages([
                    'status_proses' => 'Transaksi sudah dibatalkan; proses produksi telah dihentikan.',
                ]);
            }

            if ($detail->status_proses === 'HILANG') {
                throw ValidationException::withMessages([
                    'status_proses' => 'Item berstatus HILANG tidak dapat ditandai selesai atau dilanjutkan proses produksinya.',
                ]);
            }

            $layanan = $detail->layanan;
            $tahapBerikutnya = $layanan->tahapanBerikutnya($detail->status_proses);

            if (! $tahapBerikutnya) {
                throw ValidationException::withMessages([
                    'status_proses' => 'Detail pakaian ini sudah berada di tahap akhir (' . $detail->status_proses . ').',
                ]);
            }

            if ($statusTarget && $statusTarget !== $tahapBerikutnya) {
                $tahapBerikutnya = $statusTarget;
            }

            $statusLama = $detail->status_proses;
            $detail->update([
                'status_proses' => $tahapBerikutnya,
            ]);

            RiwayatProses::create([
                'id_detail' => $detail->id,
                'waktu' => now(),
                'id_petugas' => $idPetugas,
                'status_lama' => $statusLama,
                'status_baru' => $tahapBerikutnya,
                'catatan_perubahan' => $catatan ?: "Proses diperbarui dari {$statusLama} ke {$tahapBerikutnya}",
            ]);

            return $detail->fresh(['layanan', 'riwayatProses.petugas']);
        });
    }

    /**
     * Kondisi Khusus #4 & #5: Laporkan pakaian rusak atau hilang beserta usulan kompensasi
     */
    public function laporkanInsiden(DetailPakaian $detail, string $jenis, string $keterangan, float $usulanNominal, int $idPetugas): LaporanInsiden
    {
        return DB::transaction(function () use ($detail, $jenis, $keterangan, $usulanNominal, $idPetugas) {
            $laporan = LaporanInsiden::create([
                'id_detail' => $detail->id,
                'id_petugas' => $idPetugas,
                'jenis' => $jenis,
                'keterangan' => $keterangan,
                'usulan_nominal' => $usulanNominal,
                'tanggal' => now(),
                'status' => 'DIAJUKAN',
            ]);

            if ($jenis === 'HILANG') {
                $statusLama = $detail->status_proses;
                $detail->update(['status_proses' => 'HILANG']);

                RiwayatProses::create([
                    'id_detail' => $detail->id,
                    'waktu' => now(),
                    'id_petugas' => $idPetugas,
                    'status_lama' => $statusLama,
                    'status_baru' => 'HILANG',
                    'catatan_perubahan' => "Dilaporkan HILANG: {$keterangan} (Usulan kompensasi: Rp" . number_format($usulanNominal, 0, ',', '.') . ')',
                ]);
            } else {
                RiwayatProses::create([
                    'id_detail' => $detail->id,
                    'waktu' => now(),
                    'id_petugas' => $idPetugas,
                    'status_lama' => $detail->status_proses,
                    'status_baru' => $detail->status_proses,
                    'catatan_perubahan' => "Dilaporkan RUSAK: {$keterangan} (Usulan kompensasi: Rp" . number_format($usulanNominal, 0, ',', '.') . ')',
                ]);
            }

            return $laporan;
        });
    }

    /**
     * Persetujuan Admin atas Laporan Insiden & Penetapan Kompensasi
     */
    public function setujuiKompensasi(
        LaporanInsiden $laporan,
        float $nominalDisetujui,
        string $penyelesaian,
        string $kebijakanSnapshot,
        ?string $catatanAdmin,
        int $idAdmin
    ): Kompensasi {
        return DB::transaction(function () use ($laporan, $nominalDisetujui, $penyelesaian, $kebijakanSnapshot, $catatanAdmin, $idAdmin) {
            $detail = $laporan->detail;

            $laporan->update([
                'status' => 'DISETUJUI',
                'id_penyetuju' => $idAdmin,
                'waktu_persetujuan' => now(),
                'catatan_admin' => $catatanAdmin,
            ]);

            $kompensasi = Kompensasi::updateOrCreate(
                ['id_laporan' => $laporan->id],
                [
                    'nominal' => $nominalDisetujui,
                    'jenis_pakaian' => $detail->jenis_pakaian,
                    'kebijakan_snapshot' => $kebijakanSnapshot,
                    'penyelesaian' => $penyelesaian,
                    'tanggal_selesai' => now(),
                ]
            );

            $transaksi = $detail->transaksi;
            $this->sinkronkanTagihan($transaksi);

            return $kompensasi;
        });
    }

    /**
     * Catat pembayaran (DP / Pelunasan / Pengembalian kelebihan)
     */
    public function catatPembayaran(TransaksiLaundry $transaksi, float $nominal, string $jenis, string $metode, ?string $keterangan, int $idPetugas): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $nominal, $jenis, $metode, $keterangan, $idPetugas) {
            if ($nominal <= 0) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal pembayaran harus lebih dari nol.',
                ]);
            }

            $sisaSekarang = $transaksi->sisaTagihan();

            if (in_array($jenis, ['DP', 'PELUNASAN'], true)) {
                if ($sisaSekarang <= 0) {
                    throw ValidationException::withMessages([
                        'nominal' => 'Tagihan transaksi ini sudah lunas (Sisa tagihan Rp 0).',
                    ]);
                }

                // Jika pelanggan menyerahkan uang melebihi sisa tagihan, catat pelunasan sebesar sisa atau catat pengembalian
                if ($nominal > $sisaSekarang) {
                    $kelebihan = round($nominal - $sisaSekarang, 2);

                    Pembayaran::create([
                        'id_transaksi' => $transaksi->id,
                        'id_petugas' => $idPetugas,
                        'tanggal' => now(),
                        'jenis' => 'PELUNASAN',
                        'metode' => $metode,
                        'nominal' => $nominal,
                        'keterangan' => ($keterangan ?: 'Pembayaran pelunasan') . ' (Tunai diterima Rp' . number_format($nominal, 0, ',', '.') . ')',
                    ]);

                    Pembayaran::create([
                        'id_transaksi' => $transaksi->id,
                        'id_petugas' => $idPetugas,
                        'tanggal' => now(),
                        'jenis' => 'PENGEMBALIAN',
                        'metode' => $metode,
                        'nominal' => $kelebihan,
                        'keterangan' => 'Pengembalian kelebihan bayar (kembalian)',
                    ]);
                } else {
                    Pembayaran::create([
                        'id_transaksi' => $transaksi->id,
                        'id_petugas' => $idPetugas,
                        'tanggal' => now(),
                        'jenis' => $nominal >= $sisaSekarang ? 'PELUNASAN' : $jenis,
                        'metode' => $metode,
                        'nominal' => $nominal,
                        'keterangan' => $keterangan,
                    ]);
                }
            } else {
                // PENGEMBALIAN (akibat kelebihan potongan kompensasi atau timbang ulang)
                Pembayaran::create([
                    'id_transaksi' => $transaksi->id,
                    'id_petugas' => $idPetugas,
                    'tanggal' => now(),
                    'jenis' => 'PENGEMBALIAN',
                    'metode' => $metode,
                    'nominal' => $nominal,
                    'keterangan' => $keterangan ?: 'Penyelesaian pengembalian dana ke pelanggan',
                ]);
            }

            return $this->sinkronkanTagihan($transaksi->fresh());
        });
    }

    /**
     * Skenario Wajib Bagian 2 & Kondisi Khusus #6: Serahkan pakaian (Periksa hak pengambilan, lunas atau fasilitas kredit sah)
     */
    public function serahkanPakaian(
        TransaksiLaundry $transaksi,
        bool $gunakanKredit,
        float $nominalPelunasanSaatAmbil,
        string $metodePembayaran,
        int $idPetugas
    ): TransaksiLaundry {
        return DB::transaction(function () use ($transaksi, $gunakanKredit, $nominalPelunasanSaatAmbil, $metodePembayaran, $idPetugas) {
            $transaksi->load(['pelanggan', 'detailPakaian.laporanInsiden.kompensasi', 'pembayaran']);

            if ($transaksi->status_transaksi === 'DIBATALKAN') {
                throw ValidationException::withMessages([
                    'pengambilan' => 'Transaksi yang telah dibatalkan tidak dapat diproses melalui alur pengambilan normal.',
                ]);
            }

            if (! $transaksi->semuaDetailTuntas()) {
                throw ValidationException::withMessages([
                    'pengambilan' => 'Penyerahan ditolak: Masih ada detail pakaian yang belum selesai diproses atau memiliki laporan insiden/kehilangan yang belum disetujui penyelesaiannya oleh Admin.',
                ]);
            }

            if ($nominalPelunasanSaatAmbil > 0) {
                $this->catatPembayaran(
                    $transaksi,
                    $nominalPelunasanSaatAmbil,
                    'PELUNASAN',
                    $metodePembayaran,
                    'Pelunasan saat pengambilan pakaian',
                    $idPetugas
                );
                $transaksi->refresh();
            }

            $sisa = $transaksi->sisaTagihan();

            if ($sisa > 0) {
                if (! $gunakanKredit) {
                    throw ValidationException::withMessages([
                        'pengambilan' => 'Penyerahan ditolak: Tagihan belum lunas (Sisa Rp ' . number_format($sisa, 0, ',', '.') . '). Silakan masukkan pembayaran pelunasan atau gunakan opsi Fasilitas Kredit jika pelanggan memiliki izin kredit.',
                    ]);
                }

                $pelanggan = $transaksi->pelanggan;
                if (! $pelanggan->kredit_diizinkan) {
                    throw ValidationException::withMessages([
                        'pengambilan' => "Penyerahan dengan kredit ditolak: Pelanggan {$pelanggan->nama} tidak memiliki fasilitas izin kredit dari Admin.",
                    ]);
                }

                if (! $pelanggan->bolehBerutang($sisa, $transaksi->id)) {
                    $piutangSaatIni = $pelanggan->totalPiutangAktif($transaksi->id);
                    $batas = (float) $pelanggan->batas_kredit;
                    throw ValidationException::withMessages([
                        'pengambilan' => 'Penyerahan dengan kredit ditolak: Sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ') ditambah piutang aktif (Rp ' . number_format($piutangSaatIni, 0, ',', '.') . ') melebihi batas plafon kredit pelanggan (Rp ' . number_format($batas, 0, ',', '.') . ').',
                    ]);
                }

                // Sah menggunakan fasilitas kredit: simpan sebagai piutang, JANGAN ubah status pembayaran menjadi LUNAS
                $transaksi->update([
                    'diserahkan_pada' => now(),
                    'diambil_dengan_kredit' => true,
                    'status_transaksi' => 'SELESAI',
                ]);
            } else {
                $transaksi->update([
                    'diserahkan_pada' => now(),
                    'status_pembayaran' => 'LUNAS',
                    'status_transaksi' => 'SELESAI',
                ]);
            }

            return $transaksi->fresh();
        });
    }

    /**
     * Kondisi Khusus #8: Pembatalan setelah pencucian dimulai (Oleh Admin)
     */
    public function batalkanTransaksi(TransaksiLaundry $transaksi, float $biayaPembatalanDisepakati, string $alasanPembatalan, int $idAdmin): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $biayaPembatalanDisepakati, $alasanPembatalan, $idAdmin) {
            $transaksi->load(['detailPakaian', 'pembayaran']);

            $transaksi->update([
                'status_transaksi' => 'DIBATALKAN',
                'biaya_pembatalan' => $biayaPembatalanDisepakati,
                'catatan_pembatalan' => $alasanPembatalan,
            ]);

            foreach ($transaksi->detailPakaian as $detail) {
                RiwayatProses::create([
                    'id_detail' => $detail->id,
                    'waktu' => now(),
                    'id_petugas' => $idAdmin,
                    'status_lama' => $detail->status_proses,
                    'status_baru' => $detail->status_proses,
                    'catatan_perubahan' => "Transaksi DIBATALKAN oleh Admin pada tahap {$detail->status_proses}. Biaya tahap yang telah berjalan: Rp" . number_format($biayaPembatalanDisepakati, 0, ',', '.') . ". Alasan: {$alasanPembatalan}",
                ]);
            }

            return $this->sinkronkanTagihan($transaksi->fresh());
        });
    }

    /**
     * Jadwalkan pengantaran (Satu pengantaran dapat membawa 1..* transaksi)
     */
    public function jadwalkanPengantaran(int $idKurir, string $jadwal, array $idTransaksiList, ?string $catatan = null, ?int $idUpayaSebelumnya = null): Pengantaran
    {
        return DB::transaction(function () use ($idKurir, $jadwal, $idTransaksiList, $catatan, $idUpayaSebelumnya) {
            $pengantaran = Pengantaran::create([
                'id_kurir' => $idKurir,
                'jadwal' => $jadwal,
                'status' => 'MENUNGGU',
                'catatan' => $catatan,
            ]);

            foreach ($idTransaksiList as $idTransaksi) {
                $transaksi = TransaksiLaundry::with('pelanggan')->findOrFail($idTransaksi);

                if (! $transaksi->semuaDetailTuntas()) {
                    throw ValidationException::withMessages([
                        'id_transaksi' => "Transaksi {$transaksi->nomor_nota} belum selesai diproses cuci di outlet dan belum siap diantar.",
                    ]);
                }

                if ($transaksi->sudahDiterimaAtauSelesai()) {
                    throw ValidationException::withMessages([
                        'id_transaksi' => "Transaksi {$transaksi->nomor_nota} sudah selesai diserahkan kepada pelanggan dan tidak dapat dijadwalkan lagi.",
                    ]);
                }

                if ($transaksi->punyaPengantaranAktif()) {
                    throw ValidationException::withMessages([
                        'id_transaksi' => "Transaksi {$transaksi->nomor_nota} sedang memiliki jadwal pengantaran aktif dan tidak boleh dijadwalkan ganda.",
                    ]);
                }

                DetailPengantaran::create([
                    'id_pengantaran' => $pengantaran->id,
                    'id_transaksi' => $transaksi->id,
                    'alamat_snapshot' => $transaksi->pelanggan->alamat,
                    'latitude' => $transaksi->pelanggan->latitude ?? -7.8166,
                    'longitude' => $transaksi->pelanggan->longitude ?? 112.0114,
                    'status_item' => 'MENUNGGU',
                    'id_upaya_sebelumnya' => $idUpayaSebelumnya,
                ]);
            }

            return $pengantaran->fresh(['kurir', 'detailPengantaran.transaksi.pelanggan']);
        });
    }

    /**
     * Perbarui status perjalanan & status tiap item pengantaran (Termasuk Kondisi Khusus #7: Pengantaran gagal)
     */
    public function perbaruiStatusItemPengantaran(
        DetailPengantaran $detailAntar,
        string $statusBaru,
        ?string $alasanGagal = null
    ): Pengantaran {
        return DB::transaction(function () use ($detailAntar, $statusBaru, $alasanGagal) {
            if ($statusBaru === 'GAGAL' && empty(trim((string) $alasanGagal))) {
                throw ValidationException::withMessages([
                    'alasan_gagal' => 'Alasan kegagalan wajib diisi ketika paket gagal diantar (mis. pelanggan tidak di lokasi).',
                ]);
            }

            if ($statusBaru === 'DITERIMA') {
                $transaksi = $detailAntar->transaksi()
                    ->with(['pelanggan', 'detailPakaian.laporanInsiden.kompensasi', 'pembayaran'])
                    ->first();

                if ($transaksi && ! $transaksi->diserahkan_pada) {
                    $sisa = $transaksi->sisaTagihan();

                    if ($sisa > 0) {
                        $pelanggan = $transaksi->pelanggan;

                        if (! $pelanggan->kredit_diizinkan) {
                            throw ValidationException::withMessages([
                                'status_item' => "Penyerahan ditolak: Nota {$transaksi->nomor_nota} masih memiliki sisa tagihan Rp " . number_format($sisa, 0, ',', '.') . " dan pelanggan {$pelanggan->nama} tidak memiliki fasilitas izin kredit.",
                            ]);
                        }

                        if (! $pelanggan->bolehBerutang($sisa, $transaksi->id)) {
                            throw ValidationException::withMessages([
                                'status_item' => "Penyerahan ditolak: Sisa tagihan Nota {$transaksi->nomor_nota} (Rp " . number_format($sisa, 0, ',', '.') . ") melebihi batas plafon kredit pelanggan {$pelanggan->nama}.",
                            ]);
                        }

                        $transaksi->update([
                            'diserahkan_pada' => now(),
                            'diambil_dengan_kredit' => true,
                            'status_transaksi' => 'SELESAI',
                        ]);
                    } else {
                        $transaksi->update([
                            'diserahkan_pada' => now(),
                            'diambil_dengan_kredit' => false,
                            'status_pembayaran' => 'LUNAS',
                            'status_transaksi' => 'SELESAI',
                        ]);
                    }
                }
            }

            $detailAntar->update([
                'status_item' => $statusBaru,
                'alasan_gagal' => $statusBaru === 'GAGAL' ? $alasanGagal : $detailAntar->alasan_gagal,
                'diterima_pada' => $statusBaru === 'DITERIMA' ? now() : $detailAntar->diterima_pada,
            ]);

            $pengantaran = $detailAntar->pengantaran;
            $statusPerjalanan = $pengantaran->hitungStatusPerjalanan();
            $pengantaran->update(['status' => $statusPerjalanan]);

            return $pengantaran->fresh(['detailPengantaran.transaksi.pelanggan', 'kurir']);
        });
    }

    /**
     * Kondisi Khusus #9: Harga layanan berubah setelah transaksi dibuat (Buat versi TarifLayanan baru)
     */
    public function perbaruiTarifLayanan(Layanan $layanan, float $hargaBaru): TarifLayanan
    {
        return DB::transaction(function () use ($layanan, $hargaBaru) {
            $sekarang = now();

            // Tutup tarif lama yang masih terbuka
            TarifLayanan::where('id_layanan', $layanan->id)
                ->whereNull('berlaku_sampai')
                ->update(['berlaku_sampai' => $sekarang]);

            return TarifLayanan::create([
                'id_layanan' => $layanan->id,
                'berlaku_mulai' => $sekarang,
                'berlaku_sampai' => null,
                'harga_satuan' => $hargaBaru,
            ]);
        });
    }
}
