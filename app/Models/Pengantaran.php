<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengantaran extends Model
{
    protected $table = 'pengantaran';

    protected $fillable = [
        'id_kurir',
        'jadwal',
        'status',
        'catatan',
        'setoran_kasir_diterima',
        'waktu_setoran_kasir',
    ];

    protected function casts(): array
    {
        return [
            'jadwal' => 'datetime',
            'setoran_kasir_diterima' => 'boolean',
            'waktu_setoran_kasir' => 'datetime',
        ];
    }

    public function kurir()
    {
        return $this->belongsTo(Petugas::class, 'id_kurir');
    }

    public function detailPengantaran()
    {
        return $this->hasMany(DetailPengantaran::class, 'id_pengantaran')->orderBy('id');
    }

    public function hitungStatusPerjalanan(): string
    {
        $items = $this->detailPengantaran()->get();
        if ($items->isEmpty()) {
            return 'MENUNGGU';
        }

        $total = $items->count();
        $diterima = $items->where('status_item', 'DITERIMA')->count();
        $gagal = $items->where('status_item', 'GAGAL')->count();
        $dalamPerjalanan = $items->where('status_item', 'DALAM_PERJALANAN')->count();
        $diambil = $items->where('status_item', 'DIAMBIL')->count();

        if ($diterima === $total) {
            return 'DITERIMA';
        }

        if ($gagal === $total) {
            return 'GAGAL';
        }

        if (($diterima + $gagal) === $total && $diterima > 0 && $gagal > 0) {
            return 'SELESAI_SEBAGIAN';
        }

        if ($dalamPerjalanan > 0 || ($diterima + $gagal) > 0) {
            return 'DALAM_PERJALANAN';
        }

        if ($diambil > 0) {
            return 'DIAMBIL';
        }

        return 'MENUNGGU';
    }

    public function totalCodTerkumpul(): float
    {
        $total = 0.0;
        foreach ($this->detailPengantaran as $d) {
            if ($d->status_item === 'DITERIMA' && $d->transaksi) {
                $bayar = $d->transaksi->pembayaran
                    ->where('id_petugas', $this->id_kurir)
                    ->where('jenis', 'PELUNASAN')
                    ->where('metode', 'TUNAI')
                    ->sum('nominal');
                $total += (float) $bayar;
            }
        }
        return $total;
    }
}
