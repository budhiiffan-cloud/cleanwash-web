<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak : CleanWash Laundry</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 shadow-xs text-center">
        <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl font-black mx-auto mb-4 border border-rose-200">
            !
        </div>
        <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 mb-2">
            Kode 403 • Hak Akses Terbatas
        </div>
        <h1 class="text-xl font-extrabold text-slate-900 mb-2">Halaman di Luar Wewenang Akun</h1>
        <p class="text-xs text-slate-600 leading-relaxed mb-6">
            {{ $exception->getMessage() ?: 'Peran akun Anda saat ini tidak memiliki izin untuk membuka halaman ini.' }}
        </p>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 mb-6 flex items-center justify-between">
            <span class="text-slate-500 font-medium">Akun Aktif:</span>
            <span class="font-bold text-slate-900">
                {{ auth()->user()?->nama }} ({{ auth()->user()?->peran }})
            </span>
        </div>

        <div class="space-y-2">
            <a href="{{ route('dashboard') }}" class="w-full block py-2.5 px-4 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition">
                ← Kembali ke Halaman Kerja Saya
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-100 transition cursor-pointer">
                    Keluar / Ganti Akun Lain
                </button>
            </form>
        </div>
    </div>
</body>
</html>