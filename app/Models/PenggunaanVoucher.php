<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenggunaanVoucher extends Model
{
    protected $table = 'penggunaan_voucher';

    protected $fillable = [
        'id_transaksi',
        'nomor_voucher',
        'digunakan_pada',
        'potongan_diterapkan',
    ];

    protected function casts(): array
    {
        return [
            'digunakan_pada' => 'datetime',
            'potongan_diterapkan' => 'decimal:2',
        ];
    }

    public function transaksi()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'id_transaksi');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'nomor_voucher', 'nomor_voucher');
    }
}
