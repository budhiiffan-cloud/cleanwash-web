@extends('layouts.app')

@section('title', 'Nota Transaksi ' . $transaksi->nomor_nota)

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="flex items-center justify-between mb-4 print:hidden">
        <a href="{{ route('transaksi.show', $transaksi) }}" class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer">
            ← Kembali ke Detail Transaksi
        </a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
            Cetak Nota (Print)
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-300 p-8 shadow-xs">
        <div class="flex items-start justify-between border-b border-slate-200 pb-5 mb-5">
            <div>
                <div class="text-xl font-extrabold text-slate-900">CLEANWASH LAUNDRY</div>
                <div class="text-xs text-slate-500">Jl. Mayor Bismo, Kota Kediri • Telp: (0354) 778899</div>
                <div class="text-[11px] text-slate-400 mt-1">Nota Resmi Penerimaan & Bukti Pembayaran Laundry</div>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold text-slate-500 uppercase">Nomor Nota</div>
                <div class="text-lg font-extrabold text-sky-600">{{ $transaksi->nomor_nota }}</div>
                <div class="text-xs text-slate-500 mt-0.5">{{ $transaksi->tanggal_terima->format('d M Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-xs mb-6">
            <div>
                <div class="font-bold text-slate-500 uppercase text-[10px]">Pelanggan:</div>
                <div class="font-bold text-slate-900 text-sm">{{ $transaksi->pelanggan->nama }}</div>
                <div class="text-slate-600">{{ $transaksi->pelanggan->telepon }}</div>
                <div class="text-slate-500">{{ $transaksi->pelanggan->alamat }}</div>
            </div>
            <div class="text-right">
                <div class="font-bold text-slate-500 uppercase text-[10px]">Informasi Transaksi:</div>
                <div>Cara Terima: <strong>{{ $transaksi->labelCaraPenerimaan() }}</strong></div>
                <div>Petugas: <strong>{{ $transaksi->petugasTerima?->nama ?? '-' }}</strong></div>
                <div>Status Transaksi: <strong>{{ $transaksi->status_transaksi }}</strong></div>
                <div>Status Pembayaran: <strong>{{ $transaksi->status_pembayaran }}</strong></div>
            </div>
        </div>

        <table class="w-full text-xs border-collapse mb-6">
            <thead>
                <tr class="border-y border-slate-200 bg-slate-50 text-slate-600">
                    <th class="py-2.5 px-3 text-left font-bold">Jenis Pakaian & Layanan</th>
                    <th class="py-2.5 px-3 text-center font-bold">Kuantitas</th>
                    <th class="py-2.5 px-3 text-right font-bold">Tarif Snapshot</th>
                    <th class="py-2.5 px-3 text-right font-bold">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($transaksi->detailPakaian as $d)
                <tr>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800">{{ $d->jenis_pakaian }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ $d->layanan->nama }} ({{ $d->layanan->kecepatan }}) • Status: {{ $d->status_proses }}
                            @if($d->catatan) • Catatan: {{ $d->catatan }} @endif
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-center font-semibold">
                        @if($d->satuan_snapshot === 'KG')
                            {{ $d->berat_final ?? $d->berat_awal }} KG
                        @else
                            {{ $d->jumlah }} ITEM
                        @endif
                    </td>
                    <td class="py-2.5 px-3 text-right">
                        Rp {{ number_format($d->tarif_snapshot, 0, ',', '.') }}/{{ $d->satuan_snapshot }}
                    </td>
                    <td class="py-2.5 px-3 text-right font-bold">
                        Rp {{ number_format($d->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="border-t border-slate-200 pt-4 space-y-1.5 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-600">Subtotal Seluruh Detail:</span>
                <span class="font-bold">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaksi->potongan > 0)
            <div class="flex justify-between text-emerald-700">
                <span>Potongan Voucher ({{ $transaksi->penggunaanVoucher?->nomor_voucher }}):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->potongan, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($transaksi->cara_penerimaan === 'ANTAR_JEMPUT' || (float) $transaksi->biaya_ongkir > 0)
            <div class="flex justify-between text-sky-700">
                <span>Ongkir Antar Pakaian ({{ number_format((float) $transaksi->jarak_km, 2, ',', '.') }} km):</span>
                <span class="font-bold">
                    {{ (float) $transaksi->biaya_ongkir > 0 ? '+ Rp ' . number_format((float) $transaksi->biaya_ongkir, 0, ',', '.') : 'Gratis (≤ 2 km)' }}
                </span>
            </div>
            @endif
            <div class="flex justify-between font-bold text-slate-900 pt-1 border-t border-slate-100">
                <span>Total Jasa Laundry:</span>
                <span>Rp {{ number_format($transaksi->total_tagihan, 0, ',', '.') }}</span>
            </div>
            @if($transaksi->totalKompensasiPotongTagihan() > 0)
            <div class="flex justify-between text-amber-700">
                <span>Kompensasi Insiden (Potong Tagihan):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->totalKompensasiPotongTagihan(), 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="flex justify-between text-slate-700">
                <span>Total Pembayaran Diterima (DP / Pelunasan):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->totalDibayarBersih(), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-sm font-extrabold pt-2 border-t border-slate-300 {{ $transaksi->sisaTagihan() > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                <span>Sisa Tagihan Harus Dilunasi:</span>
                <span>Rp {{ number_format($transaksi->sisaTagihan(), 0, ',', '.') }}</span>
            </div>
            @if($transaksi->diambil_dengan_kredit && $transaksi->sisaTagihan() > 0)
            <div class="mt-2 p-2.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 text-[11px] font-semibold">
                Pakaian telah diserahkan dengan fasilitas kredit sah pada {{ $transaksi->diserahkan_pada?->format('d M Y H:i') }}. Sisa tagihan dicatat sebagai tagihan piutang.
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
