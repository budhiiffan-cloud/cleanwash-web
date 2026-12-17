@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaksi->nomor_nota)

@section('content')
<!-- Top Header & Step Indicator -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-extrabold text-slate-900">Nota {{ $transaksi->nomor_nota }}</h1>
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold border
                    @if($transaksi->status_transaksi === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200
                    @elseif($transaksi->status_transaksi === 'DIBATALKAN') bg-rose-50 text-rose-800 border-rose-200
                    @else bg-sky-50 text-sky-800 border-sky-200 @endif">
                    Transaksi: {{ $transaksi->status_transaksi }}
                </span>
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold border
                    @if($transaksi->status_pembayaran === 'LUNAS') bg-emerald-50 text-emerald-800 border-emerald-200
                    @elseif($transaksi->status_pembayaran === 'SEBAGIAN') bg-amber-50 text-amber-800 border-amber-200
                    @else bg-rose-50 text-rose-800 border-rose-200 @endif">
                    Pembayaran: {{ $transaksi->status_pembayaran }}
                </span>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Pelanggan: <strong class="text-slate-800">{{ $transaksi->pelanggan->nama }}</strong> ({{ $transaksi->pelanggan->telepon }}) • {{ $transaksi->pelanggan->alamat }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('transaksi.nota', $transaksi) }}" class="px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-700">
                Cetak Nota
            </a>
            <a href="{{ route('transaksi.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-400">
                ← Kembali
            </a>
        </div>
    </div>

    <!-- 3-Step Simple Progress Guide -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4 text-xs">
        <div class="p-3 rounded-lg border bg-emerald-50 border-emerald-200 text-emerald-900 flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-md bg-emerald-600 text-white font-extrabold flex items-center justify-center shrink-0 text-xs">1</span>
            <div>
                <div class="font-extrabold">Tahap 1: Nota Diterbitkan</div>
                <div class="text-[11px] text-emerald-700">Rincian cucian & harga awal terkunci</div>
            </div>
        </div>
        <div class="p-3 rounded-lg border {{ $transaksi->semuaDetailTuntas() ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-sky-50 border-sky-200 text-sky-900' }} flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-md {{ $transaksi->semuaDetailTuntas() ? 'bg-emerald-600' : 'bg-sky-600' }} text-white font-extrabold flex items-center justify-center shrink-0 text-xs">2</span>
            <div>
                <div class="font-extrabold">Tahap 2: Proses Cucian</div>
                <div class="text-[11px]">{{ $transaksi->semuaDetailTuntas() ? '✓ Semua cucian sudah selesai' : 'Cucian sedang dikerjakan' }}</div>
            </div>
        </div>
        <div class="p-3 rounded-lg border {{ $transaksi->diserahkan_pada ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }} flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-md {{ $transaksi->diserahkan_pada ? 'bg-emerald-600' : 'bg-amber-600' }} text-white font-extrabold flex items-center justify-center shrink-0 text-xs">3</span>
            <div>
                <div class="font-extrabold">Tahap 3: Pelunasan & Penyerahan</div>
                <div class="text-[11px]">{{ $transaksi->diserahkan_pada ? '✓ Sudah diserahkan ke pelanggan' : 'Menunggu pelunasan kasir' }}</div>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left 8 Cols: Proses Cucian Langsung di Sini -->
    <div class="lg:col-span-8 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Pakaian & Kontrol Proses Cuci</h2>
                    <p class="text-[11px] text-slate-500">Perbarui status tahapan cucian secara berurutan atau selesaikan seluruh item sekaligus.</p>
                </div>
                @if(auth()->user()->cekHakAkses('PENERIMAAN') && ! $transaksi->semuaDetailTuntas() && $transaksi->status_transaksi === 'AKTIF')
                    <form action="{{ route('transaksi.selesai-semua', $transaksi) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            Tandai Semua Selesai Cuci
                        </button>
                    </form>
                @endif
            </div>

            <div class="space-y-4">
                @foreach($transaksi->detailPakaian as $d)
                    @php
                        $tahapan = $d->layanan->tahapan ?? ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];
                        $tahapBerikut = $d->layanan->tahapanBerikutnya($d->status_proses);
                    @endphp
                    <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/70">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-200">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border
                                        @if($d->status_proses === 'SELESAI') bg-emerald-50 text-emerald-800 border-emerald-200
                                        @elseif($d->status_proses === 'HILANG') bg-rose-50 text-rose-800 border-rose-200
                                        @else bg-sky-50 text-sky-800 border-sky-200 @endif">
                                        {{ $d->status_proses }}
                                    </span>
                                    <span class="font-extrabold text-sm text-slate-900">{{ $d->jenis_pakaian }}</span>
                                </div>
                                <div class="text-xs text-slate-600 mt-1">
                                    Layanan: <strong class="text-slate-800">{{ $d->layanan->nama }} ({{ $d->layanan->kecepatan }})</strong>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-extrabold text-slate-900">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $d->satuan_snapshot === 'KG' ? ($d->berat_final ?? $d->berat_awal) . ' KG' : $d->jumlah . ' ITEM' }}
                                    × Rp {{ number_format($d->tarif_snapshot, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <!-- Tahapan Visual + Tombol Majukan -->
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1">
                                @foreach($tahapan as $step)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border
                                        @if($d->status_proses === $step) bg-sky-700 text-white border-sky-700
                                        @elseif(array_search($step, $tahapan) < array_search($d->status_proses, $tahapan)) bg-emerald-50 text-emerald-700 border-emerald-200
                                        @else bg-white text-slate-500 border-slate-200 @endif">
                                        {{ $step }}
                                    </span>
                                    @if(! $loop->last)
                                        <span class="text-slate-300 text-[10px]">→</span>
                                    @endif
                                @endforeach
                            </div>

                            @if(auth()->user()->cekHakAkses('PRODUKSI') && $transaksi->status_transaksi === 'AKTIF' && $tahapBerikut && $d->status_proses !== 'HILANG')
                                <form action="{{ route('produksi.tahap', $d) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status_target" value="{{ $tahapBerikut }}">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                                        Lanjut ke {{ $tahapBerikut }} →
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- Laporan Insiden jika ada -->
                        @foreach($d->laporanInsiden as $lap)
                            <div class="mt-3 p-3 rounded-lg border {{ $lap->status === 'DISETUJUI' ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-300' }} text-xs flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <strong>Insiden {{ $lap->jenis }} ({{ $lap->status }}):</strong> {{ $lap->keterangan }}
                                    • Usulan: Rp{{ number_format($lap->usulan_nominal, 0, ',', '.') }}
                                    @if($lap->kompensasi)
                                        • <strong class="text-emerald-800">Disetujui: Rp{{ number_format($lap->kompensasi->nominal, 0, ',', '.') }} ({{ $lap->kompensasi->penyelesaian }})</strong>
                                    @endif
                                </div>
                                @if($lap->status === 'DIAJUKAN' && auth()->user()->cekHakAkses('ADMIN'))
                                    <form action="{{ route('admin.insiden.setujui', $lap) }}" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="nominal" value="{{ $lap->usulan_nominal }}">
                                        <input type="hidden" name="penyelesaian" value="POTONG_TAGIHAN">
                                        <input type="hidden" name="kebijakan_snapshot" value="Disetujui Potong Tagihan">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] cursor-pointer">
                                            Setujui Potong Tagihan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach

                        <!-- Menu Lipat Opsi Lanjutan -->
                        <details class="mt-3 pt-2 border-t border-slate-200">
                            <summary class="text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                                Penyesuaian: Timbang Ulang, Lapor Insiden & Riwayat
                            </summary>
                            <div class="mt-3 space-y-3">
                                @if(auth()->user()->cekHakAkses('PRODUKSI') && $transaksi->status_transaksi === 'AKTIF')
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @if($d->satuan_snapshot === 'KG')
                                    <form action="{{ route('detail.timbang-ulang', $d) }}" method="POST" class="p-3 rounded-lg bg-white border border-slate-200 space-y-2">
                                        @csrf
                                        <div class="text-[11px] font-bold text-slate-800">Timbang Ulang Berat (KG)</div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="number" step="0.01" min="0.01" name="berat_final" value="{{ $d->berat_final }}" required
                                                class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-sky-500">
                                            <input type="text" name="alasan_timbang_ulang" value="{{ $d->alasan_timbang_ulang ?? 'Koreksi timbangan' }}" required
                                                class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-sky-500">
                                        </div>
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold hover:bg-slate-700 cursor-pointer">
                                            Simpan Berat Baru
                                        </button>
                                    </form>
                                    @endif

                                    <form action="{{ route('produksi.insiden', $d) }}" method="POST" class="p-3 rounded-lg bg-rose-50/60 border border-rose-200 space-y-2 text-xs">
                                        @csrf
                                        <div class="text-[11px] font-bold text-rose-900">Laporkan Pakaian Rusak / Hilang</div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <select name="jenis" class="rounded-lg border border-rose-300 px-2 py-1 bg-white focus:ring-2 focus:ring-rose-400">
                                                <option value="RUSAK">RUSAK</option>
                                                <option value="HILANG">HILANG</option>
                                            </select>
                                            <input type="number" step="1000" name="usulan_nominal" value="10000" required
                                                class="rounded-lg border border-rose-300 px-2 py-1 bg-white focus:ring-2 focus:ring-rose-400" placeholder="Kompensasi (Rp)">
                                        </div>
                                        <div class="flex gap-2">
                                            <input type="text" name="keterangan" placeholder="Keterangan..." required
                                                class="flex-1 rounded-lg border border-rose-300 px-2 py-1 bg-white focus:ring-2 focus:ring-rose-400">
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] cursor-pointer">Lapor</button>
                                        </div>
                                    </form>
                                </div>
                                @endif

                                @if(auth()->user()->cekHakAkses('ADMIN') && $transaksi->status_transaksi === 'AKTIF' && $d->status_proses !== 'HILANG')
                                    <form action="{{ route('detail.ubah-layanan', $d) }}" method="POST" class="p-3 rounded-lg bg-sky-50/70 border border-sky-200 space-y-2 text-xs">
                                        @csrf
                                        <div class="text-[11px] font-bold text-sky-900">Ubah Layanan Setelah Proses Dimulai (Khusus Admin)</div>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                                            <select name="id_layanan_baru" required class="rounded-lg border border-sky-300 px-2.5 py-1.5 bg-white text-xs focus:ring-2 focus:ring-sky-500">
                                                @foreach($layananList->where('basis_harga', $d->satuan_snapshot) as $lay)
                                                    @php $tarifLay = $lay->tarifAktifPada(); @endphp
                                                    <option value="{{ $lay->id }}" @selected($lay->id === $d->id_layanan)>
                                                        {{ $lay->nama }} ({{ $lay->kecepatan }}) - Rp{{ number_format($tarifLay?->harga_satuan ?? 0, 0, ',', '.') }}/{{ $lay->basis_harga }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="number" step="1" name="selisih_biaya" value="0" required
                                                placeholder="Penyesuaian Biaya Disepakati (Rp)"
                                                title="Penyesuaian Biaya Disepakati (Rp)"
                                                class="rounded-lg border border-sky-300 px-2.5 py-1.5 bg-white text-xs focus:ring-2 focus:ring-sky-500">
                                            <input type="text" name="catatan_admin" placeholder="Alasan perubahan layanan..." required
                                                class="rounded-lg border border-sky-300 px-2.5 py-1.5 bg-white text-xs focus:ring-2 focus:ring-sky-500">
                                        </div>
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-sky-700 hover:bg-sky-800 text-white text-[11px] font-bold cursor-pointer">
                                            Ubah Layanan
                                        </button>
                                    </form>
                                @endif

                                <div class="text-[11px] text-slate-600 space-y-1">
                                    <div class="font-bold">Riwayat Proses:</div>
                                    @foreach($d->riwayatProses as $r)
                                        <div class="bg-white px-2.5 py-1 rounded-md border border-slate-200 flex justify-between">
                                            <span><strong>{{ $r->status_baru }}</strong> : {{ $r->catatan_perubahan }}</span>
                                            <span class="text-slate-500 font-medium">{{ $r->waktu->format('d/m H:i') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </details>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Right 4 Cols: Ringkasan Tagihan & Penyelesaian -->
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-slate-900 text-white rounded-xl p-5 shadow-xs space-y-2 text-xs border border-slate-800">
            <h2 class="text-sm font-extrabold text-sky-300 mb-2">Ringkasan Tagihan</h2>
            <div class="flex justify-between">
                <span class="text-slate-300">Subtotal Detail:</span>
                <span class="font-bold">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaksi->potongan > 0)
            <div class="flex justify-between text-emerald-400">
                <span>Voucher ({{ $transaksi->penggunaanVoucher?->nomor_voucher }}):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->potongan, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($transaksi->cara_penerimaan === 'ANTAR_JEMPUT' || (float) $transaksi->biaya_ongkir > 0)
            <div class="flex justify-between text-sky-300">
                <span>Ongkir Antar Pakaian ({{ number_format((float) $transaksi->jarak_km, 2, ',', '.') }} km):</span>
                <span class="font-bold">
                    {{ (float) $transaksi->biaya_ongkir > 0 ? '+ Rp ' . number_format((float) $transaksi->biaya_ongkir, 0, ',', '.') : 'Gratis (≤ 2 km)' }}
                </span>
            </div>
            @endif
            <div class="flex justify-between pt-2 border-t border-slate-700 font-bold text-sm">
                <span>Total Jasa Laundry:</span>
                <span>Rp {{ number_format($transaksi->total_tagihan, 0, ',', '.') }}</span>
            </div>
            @if($transaksi->totalKompensasiPotongTagihan() > 0)
            <div class="flex justify-between text-amber-300">
                <span>Kompensasi (Potong Tagihan):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->totalKompensasiPotongTagihan(), 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="flex justify-between text-slate-300">
                <span>Sudah Dibayar (DP/Cicilan):</span>
                <span class="font-bold">- Rp {{ number_format($transaksi->totalDibayarBersih(), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between pt-2 border-t border-slate-700 font-extrabold text-base {{ $transaksi->sisaTagihan() > 0 ? 'text-amber-400' : 'text-emerald-400' }}">
                <span>Sisa Tagihan:</span>
                <span>Rp {{ number_format($transaksi->sisaTagihan(), 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Panel Pelunasan & Penyerahan -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <h3 class="text-sm font-extrabold text-slate-900 mb-1">Pelunasan & Penyerahan Cucian</h3>
            <p class="text-[11px] text-slate-500 mb-3">
                Terima sisa pembayaran dan serahkan cucian yang telah selesai kepada pelanggan.
            </p>

            @if($transaksi->status_transaksi === 'DIBATALKAN')
                <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1">
                    <div class="font-extrabold">Transaksi Dibatalkan</div>
                    <div>Biaya Pembatalan Disepakati: <strong>Rp {{ number_format((float) ($transaksi->biaya_pembatalan ?? 0), 0, ',', '.') }}</strong></div>
                    @if($transaksi->catatan_pembatalan)
                        <div>Alasan: {{ $transaksi->catatan_pembatalan }}</div>
                    @endif
                </div>
            @elseif($transaksi->diserahkan_pada)
                <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-bold">
                    ✓ Transaksi Selesai : Pakaian telah diserahkan pada {{ $transaksi->diserahkan_pada->format('d M Y H:i') }}.
                </div>
            @elseif(auth()->user()->cekHakAkses('PENERIMAAN'))
                <form action="{{ route('transaksi.serahkan', $transaksi) }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nominal Pelunasan (Rp)</label>
                            <input type="number" step="1" min="0" name="nominal_pelunasan" value="{{ $transaksi->sisaTagihan() }}"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 font-bold focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Metode Bayar</label>
                            <select name="metode_pembayaran" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                                <option value="TUNAI">TUNAI</option>
                                <option value="QRIS">QRIS</option>
                                <option value="TRANSFER">TRANSFER</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-start gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 cursor-pointer">
                        <input type="checkbox" name="gunakan_kredit" value="1" class="mt-0.5 rounded border-slate-300 focus:ring-sky-500">
                        <span class="text-[11px]">
                            Serahkan tanpa bayar penuh (<strong>Fasilitas Kredit</strong>: {{ $transaksi->pelanggan->kredit_diizinkan ? 'Izin kredit aktif, batas Rp' . number_format($transaksi->pelanggan->batas_kredit, 0, ',', '.') : 'Tidak diizinkan kredit' }})
                        </span>
                    </label>

                    <button type="submit" class="w-full py-3 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-extrabold text-xs shadow-xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                        {{ $transaksi->sisaTagihan() > 0 ? 'Lunasi & Serahkan Pakaian' : 'Serahkan Pakaian' }}
                    </button>
                </form>
            @else
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                    <div>Status Pembayaran: <strong>{{ $transaksi->status_pembayaran }}</strong></div>
                    <div>Sisa Tagihan: <strong>Rp {{ number_format($transaksi->sisaTagihan(), 0, ',', '.') }}</strong></div>
                    <div class="text-[11px] text-slate-500">Pelunasan dan penyerahan pakaian hanya dapat dilakukan oleh Kasir atau Admin.</div>
                </div>
            @endif
        </div>

        <!-- Panel Riwayat Pembayaran & Pengembalian Dana -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900">Riwayat Pembayaran</h3>

            @if($transaksi->kelebihanBayarAtauKompensasi() > 0)
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-300 text-xs text-amber-900 font-semibold">
                    Perhatian: Terdapat kelebihan bayar / kompensasi sebesar
                    <strong>Rp {{ number_format($transaksi->kelebihanBayarAtauKompensasi(), 0, ',', '.') }}</strong>
                    yang perlu dikembalikan ke pelanggan.
                </div>
            @endif

            <div class="space-y-2 text-xs">
                @forelse($transaksi->pembayaran as $bayar)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border
                                    @if($bayar->jenis === 'PENGEMBALIAN') bg-rose-50 text-rose-800 border-rose-200
                                    @elseif($bayar->jenis === 'PELUNASAN') bg-emerald-50 text-emerald-800 border-emerald-200
                                    @else bg-sky-50 text-sky-800 border-sky-200 @endif">
                                    {{ $bayar->jenis }}
                                </span>
                                <span class="font-bold text-slate-800">{{ $bayar->metode }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $bayar->tanggal->format('d M Y H:i') }} • {{ $bayar->petugas?->nama ?? '-' }}
                            </div>
                            @if($bayar->keterangan)
                                <div class="text-[11px] text-slate-600 mt-0.5">{{ $bayar->keterangan }}</div>
                            @endif
                        </div>
                        <div class="font-extrabold whitespace-nowrap {{ $bayar->jenis === 'PENGEMBALIAN' ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ $bayar->jenis === 'PENGEMBALIAN' ? '-' : '+' }} Rp {{ number_format($bayar->nominal, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="text-[11px] text-slate-500">Belum ada pembayaran tercatat.</div>
                @endforelse
            </div>

            @if(auth()->user()->cekHakAkses('PENERIMAAN'))
                <details class="pt-2 border-t border-slate-100" @if($transaksi->kelebihanBayarAtauKompensasi() > 0) open @endif>
                    <summary class="text-[11px] font-bold text-sky-700 hover:text-sky-900 cursor-pointer">
                        + Catat Pembayaran Terpisah / Pengembalian Dana
                    </summary>
                    <form action="{{ route('transaksi.pembayaran', $transaksi) }}" method="POST" class="mt-3 space-y-2.5 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jenis</label>
                                <select name="jenis" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                    <option value="DP">DP / Cicilan</option>
                                    <option value="PELUNASAN">PELUNASAN</option>
                                    <option value="PENGEMBALIAN" @selected($transaksi->kelebihanBayarAtauKompensasi() > 0)>PENGEMBALIAN</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Metode</label>
                                <select name="metode" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                                    <option value="TUNAI">TUNAI</option>
                                    <option value="QRIS">QRIS</option>
                                    <option value="TRANSFER">TRANSFER</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nominal (Rp)</label>
                            <input type="number" step="1" min="1" name="nominal"
                                value="{{ $transaksi->kelebihanBayarAtauKompensasi() > 0 ? $transaksi->kelebihanBayarAtauKompensasi() : $transaksi->sisaTagihan() }}"
                                required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-bold bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                            <input type="text" name="keterangan" placeholder="Contoh: Cicilan tahap 2 / Pengembalian kelebihan bayar"
                                class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition cursor-pointer">
                            Simpan Catatan Pembayaran
                        </button>
                    </form>
                </details>
            @endif
        </div>

        @if(auth()->user()->cekHakAkses('ADMIN') && $transaksi->status_transaksi === 'AKTIF' && ! $transaksi->diserahkan_pada)
        <!-- Panel Pembatalan Transaksi (Khusus Admin) -->
        <div class="bg-rose-50/70 rounded-xl border border-rose-200 p-5 shadow-2xs">
            <details>
                <summary class="text-xs font-extrabold text-rose-900 cursor-pointer">
                    Pembatalan Transaksi (Khusus Admin)
                </summary>
                <p class="text-[11px] text-rose-700 mt-2 mb-3">
                    Batalkan transaksi aktif dengan tetap menyimpan nota, riwayat proses, dan pembayaran yang sudah masuk.
                </p>
                <form action="{{ route('transaksi.batalkan', $transaksi) }}" method="POST"
                    onsubmit="return confirm('Yakin membatalkan transaksi ini? Riwayat & nota tetap tersimpan.')"
                    class="space-y-2.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-rose-900 mb-1">Biaya Pembatalan Disepakati (Rp)</label>
                        <input type="number" step="1" min="0" name="biaya_pembatalan" value="0" required
                            class="w-full rounded-lg border border-rose-300 px-2.5 py-1.5 font-bold bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label class="block font-bold text-rose-900 mb-1">Alasan Pembatalan</label>
                        <input type="text" name="alasan_pembatalan" placeholder="Tuliskan alasan pembatalan..." required
                            class="w-full rounded-lg border border-rose-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs transition cursor-pointer">
                        Batalkan Transaksi
                    </button>
                </form>
            </details>
        </div>
        @endif
    </div>
</div>
@endsection
