@extends('layouts.app')

@section('title', 'Login Petugas')

@section('content')
<div class="max-w-4xl mx-auto my-8 grid grid-cols-1 md:grid-cols-12 bg-white rounded-xl shadow-xs border border-slate-200 overflow-hidden">
    <!-- Left Info Panel (Tenang & Profesional - ENERGY 1) -->
    <div class="md:col-span-6 bg-slate-900 text-white p-8 flex flex-col justify-between border-b md:border-b-0 md:border-r border-slate-800">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-sky-950 text-sky-300 text-xs font-semibold mb-4 border border-sky-800/60">
                Sistem Informasi Laundry CleanWash
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight mb-3 text-slate-100">
                Portal Operasional Petugas & Admin CleanWash
            </h1>
            <p class="text-slate-300 text-xs sm:text-sm leading-relaxed mb-6 font-normal">
                Portal kerja staf kasir, petugas cuci, kurir, dan pengelola CleanWash. Pilih salah satu akun demo di panel kanan untuk langsung menguji alur kerja.
            </p>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-800 text-xs text-slate-400 flex items-center justify-between">
            <span>Database Terhubung:</span>
            <strong class="text-slate-200">Supabase PostgreSQL 17</strong>
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="md:col-span-6 p-8">
        <h2 class="text-lg font-extrabold text-slate-900 mb-1">Masuk ke Aplikasi</h2>
        <p class="text-xs text-slate-500 mb-6">Masukkan kredensial petugas atau klik akun demo di bawah.</p>

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Username Petugas</label>
                <input type="text" name="username" value="{{ old('username', 'admin') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                <input type="password" name="password" value="password123" required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                Masuk ke Sistem
            </button>
        </form>

        <div class="mt-7 pt-6 border-t border-slate-200">
            <div class="text-xs font-bold text-slate-700 mb-3">Klik Cepat Akun Demo (Password: <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800 font-mono">password123</code>):</div>
            <div class="grid grid-cols-2 gap-2">
                @foreach($demoAkun as $akun)
                    <form action="{{ route('login.submit') }}" method="POST">
                        @csrf
                        <input type="hidden" name="username" value="{{ $akun->username }}">
                        <input type="hidden" name="password" value="password123">
                        <button type="submit" class="w-full text-left p-2.5 rounded-lg border border-slate-200 hover:border-sky-500 hover:bg-sky-50/70 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <div class="text-xs font-bold text-slate-900">Masuk: {{ $akun->peran }}</div>
                            <div class="text-[11px] text-slate-500 truncate font-medium">{{ $akun->nama }}</div>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
