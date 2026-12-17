<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatProses extends Model
{
    protected $table = 'riwayat_proses';

    protected $fillable = [
        'id_detail',
        'waktu',
        'id_petugas',
        'status_lama',
        'status_baru',
        'catatan_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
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
}
