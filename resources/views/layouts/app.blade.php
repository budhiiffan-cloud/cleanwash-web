<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CleanWash Laundry') : Sistem Laundry CleanWash</title>
    @vite(['resources/css/app.css'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    <!-- Top Identity Bar -->
    <div class="bg-slate-900 text-slate-200 text-xs py-2 px-4 border-b border-slate-800">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-sky-950 text-sky-300 font-semibold border border-sky-800/60">
                    CleanWash Laundry
                </span>
            </div>
            @auth
            <div class="flex items-center gap-2 text-xs">
                <span class="text-slate-400">Petugas Masuk:</span>
                <span class="font-bold text-sky-300">{{ auth()->user()->nama }}</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-sky-300 border border-sky-800/80 uppercase">
                    {{ auth()->user()->peran }}
                </span>
            </div>
            @endauth
        </div>
    </div>

    <!-- Main Navbar -->
    @auth
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between min-h-16 py-2 gap-3">
                <div class="flex items-center gap-4 lg:gap-6 min-w-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0 focus:outline-none focus:ring-2 focus:ring-sky-500 rounded-lg">
                        <div class="w-9 h-9 rounded-lg bg-sky-700 flex items-center justify-center text-white font-extrabold text-sm tracking-wide shadow-xs">
                            CW
                        </div>
                        <div class="hidden sm:block">
                            <div class="font-extrabold text-slate-900 leading-none text-base">CleanWash</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">Sistem Operasional Laundry</div>
                        </div>
                    </a>

                    <!-- Scrollable Nav Container for Mobile without Collapsing Clutter -->
                    <nav class="flex items-center gap-1 overflow-x-auto no-scrollbar py-1">
                        @if(auth()->user()->cekHakAkses('PENERIMAAN'))
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('dashboard') ? 'bg-sky-50 text-sky-800 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Beranda
                        </a>
                        @endif

                        @if(auth()->user()->cekHakAkses('PENERIMAAN'))
                        <a href="{{ route('transaksi.create') }}" class="px-3 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('transaksi.create') ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 hover:bg-sky-100' }}">
                            + Terima Cucian Baru
                        </a>
                        @endif

                        @if(auth()->user()->cekHakAkses('PENERIMAAN', 'PRODUKSI'))
                        <a href="{{ route('transaksi.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('transaksi.index', 'transaksi.show') ? 'bg-sky-50 text-sky-800 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Daftar Transaksi
                        </a>
                        @endif

                        @if(auth()->user()->cekHakAkses('PRODUKSI'))
                        <a href="{{ route('produksi.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('produksi.*') ? 'bg-sky-50 text-sky-800 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Proses Cuci
                        </a>
                        @endif

                        @if(auth()->user()->cekHakAkses('PENERIMAAN', 'KURIR'))
                        <a href="{{ route('pengantaran.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('pengantaran.*') ? 'bg-sky-50 text-sky-800 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Pengantaran & Kurir
                        </a>
                        @endif

                        @if(auth()->user()->cekHakAkses('ADMIN'))
                        <a href="{{ route('admin.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 {{ request()->routeIs('admin.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Pengaturan & Tarif
                        </a>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="text-right hidden sm:block">
                        <div class="text-xs font-bold text-slate-800">{{ auth()->user()->nama }}</div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                            {{ auth()->user()->peran }}
                        </span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-500">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    @endauth

    <!-- Flash Alerts -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-900 flex items-start justify-between shadow-2xs">
                <div class="flex items-center gap-2.5 font-medium">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-600 text-white text-xs font-bold" aria-hidden="true">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-900 shadow-2xs">
                <div class="font-bold mb-1">Perhatian:</div>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-600 gap-2">
            <div>
                <strong class="text-slate-800">CleanWash</strong> • Sistem Kasir, Produksi & Pengantaran Laundry
            </div>
        </div>
    </footer>
</body>
</html>
