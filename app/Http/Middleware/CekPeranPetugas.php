<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeranPetugas
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->cekHakAkses(...$roles)) {
            abort(403, 'Akses ditolak: Peran Anda (' . $user->peran . ') tidak memiliki izin untuk tindakan ini.');
        }

        return $next($request);
    }
}
