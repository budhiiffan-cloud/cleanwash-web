<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPengantaran extends Model
{
    protected $table = 'detail_pengantaran';

    protected $fillable = [
        'id_pengantaran',
        'id_transaksi',
        'alamat_snapshot',
        'latitude',
        'longitude',
        'status_item',
        'alasan_gagal',
        'penerima_paket',
        'nominal_cod_diterima',
        'diterima_pada',
        'id_upaya_sebelumnya',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'nominal_cod_diterima' => 'decimal:2',
            'diterima_pada' => 'datetime',
        ];
    }

    public function pengantaran()
    {
        return $this->belongsTo(Pengantaran::class, 'id_pengantaran');
    }

    public function transaksi()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'id_transaksi');
    }

    public function upayaSebelumnya()
    {
        return $this->belongsTo(self::class, 'id_upaya_sebelumnya');
    }

    public function upayaBerikutnya()
    {
        return $this->hasOne(self::class, 'id_upaya_sebelumnya');
    }
}
