<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPakaian extends Model
{
    protected $table = 'detail_pakaian';

    protected $fillable = [
        'id_transaksi',
        'id_layanan',
        'jenis_pakaian',
        'catatan',
        'berat_awal',
        'berat_final',
        'alasan_timbang_ulang',
        'jumlah',
        'satuan_snapshot',
        'tarif_snapshot',
        'biaya_tambahan_perubahan',
        'subtotal',
        'status_proses',
    ];

    protected function casts(): array
    {
        return [
            'berat_awal' => 'decimal:2',
            'berat_final' => 'decimal:2',
            'jumlah' => 'integer',
            'tarif_snapshot' => 'decimal:2',
            'biaya_tambahan_perubahan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function transaksi()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'id_transaksi');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_layanan');
    }

    public function riwayatProses()
    {
        return $this->hasMany(RiwayatProses::class, 'id_detail')->orderBy('waktu');
    }

    public function laporanInsiden()
    {
        return $this->hasMany(LaporanInsiden::class, 'id_detail')->orderByDesc('tanggal');
    }

    public function hitungSubtotal(): float
    {
        $kuantitas = $this->satuan_snapshot === 'KG'
            ? (float) ($this->berat_final ?? $this->berat_awal ?? 0)
            : (float) ($this->jumlah ?? 0);

        $dasar = $kuantitas * (float) $this->tarif_snapshot;

        return max(0.0, round($dasar + (float) $this->biaya_tambahan_perubahan, 2));
    }
}
