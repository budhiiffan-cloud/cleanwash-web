@extends('layouts.app')

@section('title', 'Daftar Transaksi Laundry')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Transaksi Laundry & Pembayaran</h1>
        <p class="text-xs text-slate-500 mt-0.5">Cari riwayat nota, pantau status pengerjaan, dan periksa pelunasan tagihan.</p>
    </div>
    @if(auth()->user()->cekHakAkses('PENERIMAAN'))
        <a href="{{ route('transaksi.create') }}" class="px-4 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs sm:text-sm shadow-xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
            + Catat Transaksi Baru
        </a>
    @endif
</div>

<!-- Filter Bar -->
<form method="GET" action="{{ route('transaksi.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-3 shadow-2xs">
    <div>
        <label class="block text-[11px] font-bold text-slate-700 mb-1">Cari Nomor Nota / Pelanggan</label>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Contoh: CW-20261118-001 atau Budi"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
    </div>
    <div>
        <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Transaksi</label>
        <select name="status_transaksi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
            <option value="">Semua Status Transaksi</option>
            @foreach(['AKTIF', 'SELESAI', 'DIBATALKAN'] as $st)
                <option value="{{ $st }}" @selected(request('status_transaksi') === $st)>{{ $st }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Pembayaran</label>
        <select name="status_pembayaran" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
            <option value="">Semua Status Pembayaran</option>
            @foreach(['BELUM_BAYAR', 'SEBAGIAN', 'LUNAS'] as $sp)
                <option value="{{ $sp }}" @selected(request('status_pembayaran') === $sp)>{{ $sp }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-700">
            Terapkan Filter
        </button>
        <a href="{{ route('transaksi.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-400">
            Reset
        </a>
    </div>
</form>

<!-- Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <th class="py-3 px-4 font-bold">Nota & Waktu</th>
                    <th class="py-3 px-4 font-bold">Pelanggan</th>
                    <th class="py-3 px-4 font-bold">Rincian Detail & Proses</th>
                    <th class="py-3 px-4 font-bold text-right">Subtotal & Voucher</th>
                    <th class="py-3 px-4 font-bold text-right">Total Jasa</th>
                    <th class="py-3 px-4 font-bold text-right">Sisa Tagihan</th>
                    <th class="py-3 px-4 font-bold text-center">Status Transaksi</th>
                    <th class="py-3 px-4 font-bold text-center">Status Bayar</th>
                    <th class="py-3 px-4 font-bold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($transaksiList as $trx)
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <a href="{{ route('transaksi.show', $trx) }}" class="font-extrabold text-sky-700 hover:underline focus:outline-none focus:ring-2 focus:ring-sky-500 rounded">{{ $trx->nomor_nota }}</a>
                        <div class="text-[11px] text-slate-500 font-medium">{{ $trx->tanggal_terima->format('d M Y H:i') }}</div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="font-bold text-slate-800">{{ $trx->pelanggan->nama }}</div>
                        <div class="text-[11px] text-slate-500">{{ $trx->pelanggan->telepon }}</div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="space-y-1">
                            @foreach($trx->detailPakaian as $d)
                                <div class="flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold border
                                        @if($d->status_proses === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200
                                        @elseif($d->status_proses === 'HILANG') bg-rose-50 text-rose-800 border-rose-200
                                        @else bg-slate-100 text-slate-800 border-slate-200 @endif">
                                        {{ $d->status_proses }}
                                    </span>
                                    <span class="font-medium text-slate-700">{{ $d->jenis_pakaian }}</span>
                                    <span class="text-slate-500 text-[11px]">
                                        ({{ $d->satuan_snapshot === 'KG' ? ($d->berat_final ?? $d->berat_awal) . ' KG' : $d->jumlah . ' ITEM' }})
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div>Rp {{ number_format($trx->subtotal, 0, ',', '.') }}</div>
                        @if($trx->potongan > 0)
                            <div class="text-[10px] text-emerald-700 font-semibold">
                                Voucher {{ $trx->penggunaanVoucher?->nomor_voucher }}: -Rp {{ number_format($trx->potongan, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                        Rp {{ number_format($trx->total_tagihan, 0, ',', '.') }}
                        @if((float) $trx->biaya_ongkir > 0)
                            <div class="text-[10px] text-sky-700 font-semibold">Termasuk Ongkir Rp {{ number_format((float) $trx->biaya_ongkir, 0, ',', '.') }}</div>
                        @endif
                        @if($trx->totalKompensasiPotongTagihan() > 0)
                            <div class="text-[10px] text-amber-700 font-semibold">Kompensasi: -Rp {{ number_format($trx->totalKompensasiPotongTagihan(), 0, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right font-extrabold whitespace-nowrap {{ $trx->sisaTagihan() > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                        Rp {{ number_format($trx->sisaTagihan(), 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border
                            @if($trx->status_transaksi === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200
                            @elseif($trx->status_transaksi === 'DIBATALKAN') bg-rose-50 text-rose-800 border-rose-200
                            @else bg-sky-50 text-sky-800 border-sky-200 @endif">
                            {{ $trx->status_transaksi }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border
                            @if($trx->status_pembayaran === 'LUNAS') bg-emerald-50 text-emerald-800 border-emerald-200
                            @elseif($trx->status_pembayaran === 'SEBAGIAN') bg-amber-50 text-amber-800 border-amber-200
                            @else bg-rose-50 text-rose-800 border-rose-200 @endif">
                            {{ $trx->status_pembayaran }}
                        </span>
                        @if($trx->diambil_dengan_kredit && $trx->sisaTagihan() > 0)
                            <div class="text-[10px] text-amber-800 font-bold mt-0.5">KREDIT</div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <a href="{{ route('transaksi.show', $trx) }}" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
                            Kelola Nota
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="py-12 px-4 text-center">
                        <div class="max-w-sm mx-auto space-y-2">
                            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 font-bold flex items-center justify-center mx-auto text-base">
                                ≡
                            </div>
                            <div class="font-bold text-slate-800 text-sm">Tidak Ditemukan Transaksi</div>
                            <p class="text-xs text-slate-500">
                                Tidak ada data transaksi yang cocok dengan kata kunci atau filter yang Anda pilih.
                            </p>
                            <div class="pt-2">
                                <a href="{{ route('transaksi.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-100 transition inline-block">
                                    Reset Semua Filter
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transaksiList->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
            {{ $transaksiList->links() }}
        </div>
    @endif
</div>
@endsection
