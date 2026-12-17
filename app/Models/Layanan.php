<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    protected $table = 'layanan';

    protected $fillable = [
        'nama',
        'basis_harga',
        'kecepatan',
        'tahapan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tahapan' => 'array',
            'aktif' => 'boolean',
        ];
    }

    public function tarifLayanan()
    {
        return $this->hasMany(TarifLayanan::class, 'id_layanan')->orderByDesc('berlaku_mulai');
    }

    public function tarifAktifPada($tanggal = null): ?TarifLayanan
    {
        $waktu = $tanggal ? \Illuminate\Support\Carbon::parse($tanggal) : now();

        return $this->tarifLayanan
            ->first(fn (TarifLayanan $t) => $t->berlakuPada($waktu))
            ?? $this->tarifLayanan->first();
    }

    public function tahapanBerikutnya(string $statusSekarang): ?string
    {
        $daftar = $this->tahapan ?? ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];
        $idx = array_search($statusSekarang, $daftar, true);

        if ($idx === false || $idx + 1 >= count($daftar)) {
            return null;
        }

        return $daftar[$idx + 1];
    }
}
