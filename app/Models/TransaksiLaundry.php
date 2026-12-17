<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiLaundry extends Model
{
    protected $table = 'transaksi_laundry';

    protected $fillable = [
        'nomor_nota',
        'id_pelanggan',
        'id_petugas_terima',
        'cara_penerimaan',
        'tanggal_terima',
        'status_transaksi',
        'subtotal',
        'potongan',
        'jarak_km',
        'biaya_ongkir',
        'total_tagihan',
        'status_pembayaran',
        'diserahkan_pada',
        'diambil_dengan_kredit',
        'catatan_pembatalan',
        'biaya_pembatalan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'datetime',
            'diserahkan_pada' => 'datetime',
            'subtotal' => 'decimal:2',
            'potongan' => 'decimal:2',
            'jarak_km' => 'decimal:2',
            'biaya_ongkir' => 'decimal:2',
            'total_tagihan' => 'decimal:2',
            'biaya_pembatalan' => 'decimal:2',
            'diambil_dengan_kredit' => 'boolean',
        ];
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan');
    }

    public function petugasTerima()
    {
        return $this->belongsTo(Petugas::class, 'id_petugas_terima');
    }

    public function detailPakaian()
    {
        return $this->hasMany(DetailPakaian::class, 'id_transaksi')->orderBy('id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_transaksi')->orderBy('tanggal');
    }

    public function penggunaanVoucher()
    {
        return $this->hasOne(PenggunaanVoucher::class, 'id_transaksi');
    }

    public function detailPengantaran()
    {
        return $this->hasMany(DetailPengantaran::class, 'id_transaksi')->orderByDesc('id');
    }

    public function totalKompensasiPotongTagihan(): float
    {
        $total = 0.0;
        foreach ($this->detailPakaian as $detail) {
            foreach ($detail->laporanInsiden as $laporan) {
                if ($laporan->status === 'DISETUJUI' && $laporan->kompensasi && $laporan->kompensasi->penyelesaian === 'POTONG_TAGIHAN') {
                    $total += (float) $laporan->kompensasi->nominal;
                }
            }
        }

        return $total;
    }

    public function totalKompensasiTunai(): float
    {
        $total = 0.0;
        foreach ($this->detailPakaian as $detail) {
            foreach ($detail->laporanInsiden as $laporan) {
                if ($laporan->status === 'DISETUJUI' && $laporan->kompensasi && $laporan->kompensasi->penyelesaian === 'TUNAI') {
                    $total += (float) $laporan->kompensasi->nominal;
                }
            }
        }

        return $total;
    }

    public function totalPembayaranMasuk(): float
    {
        return (float) $this->pembayaran
            ->whereIn('jenis', ['DP', 'PELUNASAN'])
            ->sum('nominal');
    }

    public function totalPengembalian(): float
    {
        return (float) $this->pembayaran
            ->where('jenis', 'PENGEMBALIAN')
            ->sum('nominal');
    }

    public function totalDibayarBersih(): float
    {
        return max(0.0, $this->totalPembayaranMasuk() - $this->totalPengembalian());
    }

    public function sisaTagihan(): float
    {
        $tagihanAcuan = $this->status_transaksi === 'DIBATALKAN' && $this->biaya_pembatalan !== null
            ? (float) $this->biaya_pembatalan
            : (float) $this->total_tagihan;

        $sisa = $tagihanAcuan - $this->totalKompensasiPotongTagihan() - $this->totalDibayarBersih();

        return max(0.0, round($sisa, 2));
    }

    public function kelebihanBayarAtauKompensasi(): float
    {
        $tagihanAcuan = $this->status_transaksi === 'DIBATALKAN' && $this->biaya_pembatalan !== null
            ? (float) $this->biaya_pembatalan
            : (float) $this->total_tagihan;

        $selisih = ($this->totalKompensasiPotongTagihan() + $this->totalDibayarBersih()) - $tagihanAcuan;

        return max(0.0, round($selisih, 2));
    }

    public function semuaDetailTuntas(): bool
    {
        if ($this->detailPakaian->isEmpty()) {
            return false;
        }

        foreach ($this->detailPakaian as $detail) {
            if ($detail->status_proses === 'SELESAI') {
                // Pastikan tidak ada insiden yang masih DIAJUKAN
                $adaInsidenGantung = $detail->laporanInsiden->contains(fn ($l) => $l->status === 'DIAJUKAN');
                if ($adaInsidenGantung) {
                    return false;
                }
                continue;
            }

            if ($detail->status_proses === 'HILANG') {
                // Pakaian hilang dianggap tuntas jika laporan kehilangannya sudah DISETUJUI kompensasinya
                $sudahDiselesaikan = $detail->laporanInsiden
                    ->where('jenis', 'HILANG')
                    ->where('status', 'DISETUJUI')
                    ->isNotEmpty();

                if (! $sudahDiselesaikan) {
                    return false;
                }
                continue;
            }

            return false;
        }

        return true;
    }

    public function punyaPengantaranAktif(): bool
    {
        if ($this->relationLoaded('detailPengantaran')) {
            return $this->detailPengantaran
                ->whereIn('status_item', ['MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN'])
                ->isNotEmpty();
        }

        return $this->detailPengantaran()
            ->whereIn('status_item', ['MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN'])
            ->exists();
    }

    public function sudahDiterimaAtauSelesai(): bool
    {
        if ($this->status_transaksi === 'SELESAI' || $this->diserahkan_pada !== null) {
            return true;
        }

        if ($this->relationLoaded('detailPengantaran')) {
            return $this->detailPengantaran
                ->where('status_item', 'DITERIMA')
                ->isNotEmpty();
        }

        return $this->detailPengantaran()
            ->where('status_item', 'DITERIMA')
            ->exists();
    }

    public function labelCaraPenerimaan(): string
    {
        return $this->cara_penerimaan === 'ANTAR_JEMPUT' ? 'ANTAR PAKAIAN' : 'LANGSUNG';
    }
}
