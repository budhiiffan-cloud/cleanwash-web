<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanInsiden extends Model
{
    protected $table = 'laporan_insiden';

    protected $fillable = [
        'id_detail',
        'id_petugas',
        'jenis',
        'keterangan',
        'usulan_nominal',
        'tanggal',
        'status',
        'id_penyetuju',
        'waktu_persetujuan',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'usulan_nominal' => 'decimal:2',
            'tanggal' => 'datetime',
            'waktu_persetujuan' => 'datetime',
        ];
    }

    public function detail()
    {
        return $this->belongsTo(DetailPakaian::class, 'id_detail');
    }

    public function petugas()
    {
        return $this->belongsTo(Petugas::class, 'id_petugas');
    }

    public function penyetuju()
    {
        return $this->belongsTo(Petugas::class, 'id_penyetuju');
    }

    public function kompensasi()
    {
        return $this->hasOne(Kompensasi::class, 'id_laporan');
    }
}
