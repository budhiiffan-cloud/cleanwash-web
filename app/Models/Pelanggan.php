<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $fillable = [
        'kode_uuid',
        'nama',
        'telepon',
        'alamat',
        'latitude',
        'longitude',
        'kredit_diizinkan',
        'batas_kredit',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'kredit_diizinkan' => 'boolean',
            'batas_kredit' => 'decimal:2',
        ];
    }

    public function transaksiLaundry()
    {
        return $this->hasMany(TransaksiLaundry::class, 'id_pelanggan');
    }

    public function totalPiutangAktif(?int $kecualiTransaksiId = null): float
    {
        if ($this->relationLoaded('transaksiLaundry')) {
            return (float) $this->transaksiLaundry
                ->filter(fn (TransaksiLaundry $t) => $t->status_transaksi !== 'DIBATALKAN'
                    && $t->status_pembayaran !== 'LUNAS'
                    && $t->diambil_dengan_kredit
                    && ($kecualiTransaksiId === null || $t->id !== $kecualiTransaksiId))
                ->sum(fn (TransaksiLaundry $t) => $t->sisaTagihan());
        }

        $query = $this->transaksiLaundry()
            ->with(['pembayaran', 'detailPakaian.laporanInsiden.kompensasi'])
            ->where('status_transaksi', '!=', 'DIBATALKAN')
            ->where('status_pembayaran', '!=', 'LUNAS')
            ->where('diambil_dengan_kredit', true);

        if ($kecualiTransaksiId) {
            $query->where('id', '!=', $kecualiTransaksiId);
        }

        return (float) $query->get()->sum(fn (TransaksiLaundry $t) => $t->sisaTagihan());
    }

    public function bolehBerutang(float $sisaTagihanBaru, ?int $transaksiId = null): bool
    {
        if (! $this->kredit_diizinkan) {
            return false;
        }

        $totalPiutang = $this->totalPiutangAktif($transaksiId) + $sisaTagihanBaru;

        return $totalPiutang <= (float) $this->batas_kredit;
    }
}
