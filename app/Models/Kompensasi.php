<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kompensasi extends Model
{
    protected $table = 'kompensasi';

    protected $fillable = [
        'id_laporan',
        'nominal',
        'jenis_pakaian',
        'kebijakan_snapshot',
        'penyelesaian',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal_selesai' => 'datetime',
        ];
    }

    public function laporan()
    {
        return $this->belongsTo(LaporanInsiden::class, 'id_laporan');
    }
}
