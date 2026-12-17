<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Voucher extends Model
{
    protected $table = 'voucher';

    protected $fillable = [
        'nomor_voucher',
        'nilai',
        'berlaku_mulai',
        'berlaku_sampai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
        ];
    }

    public function penggunaan()
    {
        return $this->hasOne(PenggunaanVoucher::class, 'nomor_voucher', 'nomor_voucher');
    }

    public function validPada($tanggal = null): bool
    {
        if ($this->status !== 'AKTIF') {
            return false;
        }

        $waktu = $tanggal ? Carbon::parse($tanggal) : now();

        return $waktu->betweenIncluded($this->berlaku_mulai, $this->berlaku_sampai);
    }

    public function alasanTidakValid($tanggal = null): ?string
    {
        if ($this->status !== 'AKTIF') {
            return 'Voucher sudah pernah digunakan pada transaksi lain.';
        }

        $waktu = $tanggal ? Carbon::parse($tanggal) : now();
        if ($waktu->lt($this->berlaku_mulai)) {
            return 'Masa berlaku voucher belum dimulai.';
        }

        if ($waktu->gt($this->berlaku_sampai)) {
            return 'Voucher sudah kedaluwarsa (berlaku sampai ' . $this->berlaku_sampai->format('d M Y H:i') . ').';
        }

        return null;
    }
}
