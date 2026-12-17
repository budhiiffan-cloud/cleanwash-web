@extends('layouts.app')

@section('title', 'Proses Cucian')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Antrean Produksi & Cuci</h1>
        <p class="text-xs text-slate-500 mt-0.5">
            Ubah tahapan cuci per pakaian atau tandai selesai setelah pakaian rapi disetrika dan dikemas.
        </p>
    </div>
    <form method="GET" action="{{ route('produksi.index') }}" class="flex items-center gap-2 text-xs">
        <select name="status_proses" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
            <option value="">Semua Tahapan Proses</option>
            @foreach(['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI', 'HILANG'] as $st)
                <option value="{{ $st }}" @selected(request('status_proses') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        @if(request('status_proses'))
            <a href="{{ route('produksi.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100">Reset</a>
        @endif
    </form>
</div>

<div class="space-y-4">
    @forelse($detailList as $detail)
        @php
            $tahapan = $detail->layanan->tahapan ?? ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];
        @endphp
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('transaksi.show', $detail->transaksi) }}" class="text-xs font-extrabold text-sky-700 hover:underline">
                        Nota {{ $detail->transaksi->nomor_nota }}
                    </a>
                    <span class="text-slate-300">•</span>
                    <span class="text-xs font-bold text-slate-700">{{ $detail->transaksi->pelanggan->nama }}</span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        {{ $detail->layanan->nama }}
                    </span>
                </div>
                <h2 class="text-base font-extrabold text-slate-900 mt-1">{{ $detail->jenis_pakaian }}</h2>
                <p class="text-xs text-slate-500 font-medium">
                    {{ $detail->satuan_snapshot === 'KG' ? ($detail->berat_final ?? $detail->berat_awal) . ' KG' : $detail->jumlah . ' ITEM' }}
                    @if($detail->catatan) • Catatan: <span class="text-amber-800 font-semibold">{{ $detail->catatan }}</span> @endif
                </p>
            </div>

            <!-- Tombol Status Berurutan -->
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($tahapan as $step)
                    <form action="{{ route('produksi.tahap', $detail) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="status_target" value="{{ $step }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500
                            @if($detail->status_proses === $step) bg-sky-700 text-white border-sky-700 shadow-xs
                            @elseif($step === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-700 hover:text-white
                            @else bg-slate-50 text-slate-700 border-slate-200 hover:border-sky-400 @endif">
                            {{ $step === 'SELESAI' ? '✓ ' . $step : $step }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500 text-sm">
            Tidak ada antrean cuci aktif. Seluruh pakaian telah selesai diproses.
        </div>
    @endforelse
</div>

@if($detailList->hasPages())
    <div class="mt-6">
        {{ $detailList->links() }}
    </div>
@endif
@endsection
