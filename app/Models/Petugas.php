<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Petugas extends Authenticatable
{
    use Notifiable;

    protected $table = 'petugas';

    protected $fillable = [
        'nama',
        'username',
        'password',
        'peran',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function cekHakAkses(string ...$roles): bool
    {
        if ($this->peran === 'ADMIN') {
            return true;
        }

        return in_array($this->peran, $roles, true);
    }

    public function pengantaran()
    {
        return $this->hasMany(Pengantaran::class, 'id_kurir');
    }
}
