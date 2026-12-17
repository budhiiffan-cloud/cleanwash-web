@extends('layouts.app')

@section('title', 'Beranda Kasir & Operasional')

@section('content')
<!-- Header Operasional Kasir (Tenang & Profesional - ENERGY 1) -->
<div class="bg-slate-900 rounded-xl p-6 text-white mb-6 border border-slate-800 shadow-xs">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-md bg-sky-950 text-sky-300 text-xs font-semibold mb-2 border border-sky-800/60">
                Pusat Operasional Kasir
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Kasir & Operasional CleanWash Laundry</h1>
            <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-2xl">
                Pantau antrean cuci, serah terima pakaian, dan pelunasan kasir secara langsung.
            </p>
        </div>
        <a href="{{ route('transaksi.create') }}" class="px-4 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs sm:text-sm shadow-xs transition shrink-0 text-center cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
            + Terima Cucian Baru
        </a>
    </div>

    <!-- Ringkasan Alur 3 Tahap Kerja Kasir (Kompak & Elegan) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 pt-5 mt-5 border-t border-slate-800 text-xs">
        <div class="bg-slate-800/80 rounded-lg p-3 border border-slate-700/80 flex items-start gap-2.5">
            <span class="w-5 h-5 rounded-md bg-sky-700 text-white font-extrabold flex items-center justify-center shrink-0 text-[11px]">1</span>
            <div>
                <div class="font-bold text-slate-100">Penerimaan</div>
                <p class="text-slate-400 text-[11px] mt-0.5">Catat nota, pilih pelanggan, timbang pakaian & pilih layanan.</p>
            </div>
        </div>
        <div class="bg-slate-800/80 rounded-lg p-3 border border-slate-700/80 flex items-start gap-2.5">
            <span class="w-5 h-5 rounded-md bg-amber-600 text-white font-extrabold flex items-center justify-center shrink-0 text-[11px]">2</span>
            <div>
                <div class="font-bold text-slate-100">Produksi & Cuci</div>
                <p class="text-slate-400 text-[11px] mt-0.5">Petugas cuci memperbarui tahapan atau menandai selesai cuci.</p>
            </div>
        </div>
        <div class="bg-slate-800/80 rounded-lg p-3 border border-slate-700/80 flex items-start gap-2.5">
            <span class="w-5 h-5 rounded-md bg-emerald-600 text-white font-extrabold flex items-center justify-center shrink-0 text-[11px]">3</span>
            <div>
                <div class="font-bold text-slate-100">Pelunasan & Ambil</div>
                <p class="text-slate-400 text-[11px] mt-0.5">Terima sisa pembayaran lalu serahkan pakaian bersih ke pelanggan.</p>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Angka Operasional (Kontras Tinggi WCAG AA - Temuan 2 & 10) -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs">
        <div class="text-xs text-slate-600 font-bold">Sedang Dikerjakan</div>
        <div class="text-2xl font-extrabold text-sky-700 mt-1">{{ $statistik['transaksi_aktif'] }} Nota</div>
        <div class="text-[11px] text-slate-500 mt-0.5 font-medium">{{ $statistik['transaksi_selesai'] }} nota sudah diambil</div>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs">
        <div class="text-xs text-slate-600 font-bold">Uang Masuk (Kas)</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($statistik['total_pendapatan'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5 font-medium">Total pembayaran diterima</div>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs">
        <div class="text-xs text-slate-600 font-bold">Sisa Tagihan Kasir</div>
        <div class="text-2xl font-extrabold text-rose-700 mt-1">Rp {{ number_format($statistik['total_piutang'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5 font-medium">Total tagihan belum dilunasi</div>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs">
        <div class="text-xs text-slate-600 font-bold">Voucher Promo Aktif</div>
        <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $statistik['voucher_aktif'] }} Kode</div>
        <div class="text-[11px] text-slate-500 mt-0.5 font-medium">Siap digunakan pelanggan</div>
    </div>
</div>

<!-- Tabel Utama dengan Aksi Langsung Kasir -->
<div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Antrean Cucian & Aksi Kasir</h2>
            <p class="text-xs text-slate-500 mt-0.5">Selesaikan tahapan cuci atau lunasi tagihan langsung dari tabel antrean ini.</p>
        </div>
        <a href="{{ route('transaksi.create') }}" class="px-3 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500 text-center">
            + Terima Cucian Baru
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <th class="py-3 px-4 font-bold">Nota & Pelanggan</th>
                    <th class="py-3 px-4 font-bold">Daftar Pakaian & Status</th>
                    <th class="py-3 px-4 font-bold text-right">Total Tagihan</th>
                    <th class="py-3 px-4 font-bold text-right">Sisa Tagihan</th>
                    <th class="py-3 px-4 font-bold text-center">Status</th>
                    <th class="py-3 px-4 font-bold text-right">Tindakan Kasir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($transaksiTerbaru as $trx)
                @php
                    $semuaSelesai = $trx->semuaDetailTuntas();
                    $sisa = $trx->sisaTagihan();
                @endphp
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <a href="{{ route('transaksi.show', $trx) }}" class="font-extrabold text-sm text-sky-700 hover:underline focus:outline-none focus:ring-2 focus:ring-sky-500 rounded">{{ $trx->nomor_nota }}</a>
                        <div class="font-bold text-slate-800 mt-0.5">{{ $trx->pelanggan->nama }}</div>
                        <div class="text-[11px] text-slate-500 font-medium">{{ $trx->tanggal_terima->format('d M Y H:i') }}</div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="space-y-1">
                            @foreach($trx->detailPakaian as $d)
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border
                                        @if($d->status_proses === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200
                                        @elseif($d->status_proses === 'HILANG') bg-rose-50 text-rose-800 border-rose-200
                                        @else bg-amber-50 text-amber-800 border-amber-200 @endif">
                                        {{ $d->status_proses }}
                                    </span>
                                    <span class="font-semibold text-slate-700">{{ $d->jenis_pakaian }}</span>
                                    <span class="text-slate-500 text-[11px]">
                                        ({{ $d->satuan_snapshot === 'KG' ? ($d->berat_final ?? $d->berat_awal) . ' KG' : $d->jumlah . ' Item' }} • {{ $d->layanan->nama }})
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="font-bold text-slate-900">Rp {{ number_format($trx->total_tagihan, 0, ',', '.') }}</div>
                        @if((float) $trx->biaya_ongkir > 0)
                            <div class="text-[10px] text-sky-700 font-semibold">Termasuk Ongkir Rp {{ number_format((float) $trx->biaya_ongkir, 0, ',', '.') }}</div>
                        @endif
                        @if($trx->potongan > 0)
                            <div class="text-[10px] text-emerald-700 font-semibold">Hemat Voucher Rp {{ number_format($trx->potongan, 0, ',', '.') }}</div>
                        @endif
                        @if($trx->totalKompensasiPotongTagihan() > 0)
                            <div class="text-[10px] text-amber-700 font-semibold">Potong Kompensasi Rp {{ number_format($trx->totalKompensasiPotongTagihan(), 0, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="font-extrabold text-sm {{ $sisa > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ $sisa > 0 ? 'Rp ' . number_format($sisa, 0, ',', '.') : 'LUNAS (Rp 0)' }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-medium">Dibayar: Rp {{ number_format($trx->totalDibayarBersih(), 0, ',', '.') }}</div>
                    </td>
                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        @if($trx->status_transaksi === 'SELESAI')
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Sudah Diambil
                            </span>
                        @elseif($trx->status_transaksi === 'DIBATALKAN')
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                Dibatalkan
                            </span>
                        @elseif($semuaSelesai)
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200">
                                Siap Diambil
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                Sedang Dicuci
                            </span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                            @if($trx->status_transaksi === 'AKTIF')
                                @if(! $semuaSelesai)
                                    <form action="{{ route('transaksi.selesai-semua', $trx) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] shadow-2xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-amber-500">
                                            Selesai Cuci
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('transaksi.show', $trx) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-[11px] shadow-2xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    Lunasi & Serahkan
                                </a>
                            @endif

                            <a href="{{ route('transaksi.show', $trx) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-400">
                                Buka Nota
                            </a>
                            <a href="{{ route('transaksi.nota', $trx) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-400">
                                Cetak Nota
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <!-- Empty State (Temuan 4 - R-27) -->
                <tr>
                    <td colspan="6" class="py-12 px-4 text-center">
                        <div class="max-w-sm mx-auto space-y-2">
                            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 font-bold flex items-center justify-center mx-auto text-base">
                                ≡
                            </div>
                            <div class="font-bold text-slate-800 text-sm">Belum Ada Transaksi Aktif</div>
                            <p class="text-xs text-slate-500">
                                Seluruh cucian sudah tuntas diambil pelanggan atau belum ada transaksi baru yang dicatat.
                            </p>
                            <div class="pt-2">
                                <a href="{{ route('transaksi.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition">
                                    + Catat Transaksi Baru
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
