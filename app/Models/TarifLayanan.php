<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TarifLayanan extends Model
{
    protected $table = 'tarif_layanan';

    protected $fillable = [
        'id_layanan',
        'berlaku_mulai',
        'berlaku_sampai',
        'harga_satuan',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'harga_satuan' => 'decimal:2',
        ];
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_layanan');
    }

    public function berlakuPada($tanggal = null): bool
    {
        $waktu = $tanggal ? Carbon::parse($tanggal) : now();

        if ($this->berlaku_mulai && $waktu->lt($this->berlaku_mulai)) {
            return false;
        }

        if ($this->berlaku_sampai && $waktu->gt($this->berlaku_sampai)) {
            return false;
        }

        return true;
    }
}
