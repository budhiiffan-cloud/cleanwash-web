<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Info Proyek - CleanWash Courier App</title>
    @vite(['resources/css/app.css'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4 sm:p-6">
    <div class="max-w-2xl w-full">
        <!-- Main Card -->
        <div class="bg-slate-800/80 backdrop-blur-md border border-slate-700/80 rounded-2xl shadow-2xl overflow-hidden">
            <!-- Card Header Header Accent -->
            <div class="h-3 bg-gradient-to-r from-sky-500 via-indigo-500 to-purple-500"></div>

            <div class="p-6 sm:p-8">
                <!-- Profile Header -->
                <div class="flex flex-col sm:flex-row items-center gap-5 pb-6 border-b border-slate-700/60">
                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-sky-600 to-indigo-600 flex items-center justify-center text-white text-3xl font-extrabold shadow-lg shadow-sky-500/20 shrink-0">
                        🚚
                    </div>
                    <div class="text-center sm:text-left flex-1">
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                            <span class="px-2.5 py-0.5 text-xs font-bold bg-sky-500/10 text-sky-400 border border-sky-500/30 rounded-full">Proyek UAS</span>
                            <span class="px-2.5 py-0.5 text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 rounded-full">v1.0 Operational</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">CleanWash Courier</h1>
                        <p class="text-slate-400 text-sm mt-1">Sistem Informasi Laundry & Layanan Antar Pakaian Kurir</p>
                    </div>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 my-6">
                    <div class="bg-slate-900/60 border border-slate-700/40 p-4 rounded-xl">
                        <div class="text-xs text-slate-400 font-medium">Mata Kuliah / Kelas</div>
                        <div class="text-sm font-semibold text-slate-200 mt-1">Sistem Informasi - Semester 5</div>
                    </div>
                    <div class="bg-slate-900/60 border border-slate-700/40 p-4 rounded-xl">
                        <div class="text-xs text-slate-400 font-medium">Fokus Sistem</div>
                        <div class="text-sm font-semibold text-slate-200 mt-1">Manajemen Laundry & Integration API Kurir</div>
                    </div>
                </div>

                <!-- Features Section -->
                <div class="mb-6">
                    <h2 class="text-xs uppercase font-bold text-slate-400 tracking-wider mb-3">Fitur Utama Aplikasi Kurir</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        <div class="flex items-center gap-2 bg-slate-900/40 border border-slate-800 p-2.5 rounded-lg text-slate-300">
                            <span class="text-emerald-400">✓</span> Manajemen Antar Pakaian Realtime
                        </div>
                        <div class="flex items-center gap-2 bg-slate-900/40 border border-slate-800 p-2.5 rounded-lg text-slate-300">
                            <span class="text-emerald-400">✓</span> API REST Integration (Mobile Kurir)
                        </div>
                        <div class="flex items-center gap-2 bg-slate-900/40 border border-slate-800 p-2.5 rounded-lg text-slate-300">
                            <span class="text-emerald-400">✓</span> Pelacakan Status & Geolokasi
                        </div>
                        <div class="flex items-center gap-2 bg-slate-900/40 border border-slate-800 p-2.5 rounded-lg text-slate-300">
                            <span class="text-emerald-400">✓</span> Pencatatan Setoran Kasir & Nota
                        </div>
                    </div>
                </div>

                <!-- Tech Stack Badges -->
                <div class="mb-8">
                    <h2 class="text-xs uppercase font-bold text-slate-400 tracking-wider mb-3">Teknologi Digunakan</h2>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-3 py-1 bg-slate-900 text-slate-300 border border-slate-700 text-xs font-semibold rounded-lg">Laravel 13</span>
                        <span class="px-3 py-1 bg-slate-900 text-slate-300 border border-slate-700 text-xs font-semibold rounded-lg">Flutter (Client)</span>
                        <span class="px-3 py-1 bg-slate-900 text-slate-300 border border-slate-700 text-xs font-semibold rounded-lg">Tailwind CSS</span>
                        <span class="px-3 py-1 bg-slate-900 text-slate-300 border border-slate-700 text-xs font-semibold rounded-lg">Supabase PostgreSQL</span>
                        <span class="px-3 py-1 bg-slate-900 text-slate-300 border border-slate-700 text-xs font-semibold rounded-lg">REST API / CORS</span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-slate-700/60">
                    <a href="{{ route('dashboard') }}" class="flex-1 py-2.5 px-4 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-semibold text-sm text-center transition-all shadow-lg shadow-sky-600/20">
                        Buka Dashboard Utama
                    </a>
                    <a href="{{ route('login') }}" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-700 hover:bg-slate-600 text-slate-200 font-semibold text-sm text-center transition-all border border-slate-600">
                        Halaman Login
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="bg-slate-900/80 px-6 py-3 text-center text-xs text-slate-500 border-t border-slate-800">
                &copy; {{ date('Y') }} CleanWash Laundry System — UAS Semester 5
            </div>
        </div>
    </div>
</body>
</html>
