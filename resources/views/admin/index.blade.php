@extends('layouts.app')

@section('title', 'Panel Admin : Kompensasi, Tarif & Kebijakan')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-extrabold text-slate-900">Pengaturan Tarif, Kompensasi & Fasilitas Kredit</h1>
    <p class="text-xs text-slate-500 mt-0.5">
        Kelola harga layanan, setujui klaim ganti rugi cucian, atur batas piutang kredit pelanggan, dan terbitkan voucher diskon.
    </p>
</div>

<!-- 1. Persetujuan Laporan Insiden & Kompensasi -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs mb-6">
    <h2 class="text-sm font-extrabold text-slate-900 mb-1">1. Persetujuan Laporan Insiden & Penetapan Kompensasi</h2>
    <p class="text-xs text-slate-500 mb-4">
        Admin menetapkan nominal kompensasi dan memilih penyelesaian <strong>POTONG_TAGIHAN</strong> (otomatis mengurangi sisa tagihan) atau <strong>TUNAI</strong>.
    </p>

    <div class="space-y-3">
        @forelse($laporanList as $lap)
            <div class="p-4 rounded-lg border {{ $lap->status === 'DIAJUKAN' ? 'bg-amber-50/70 border-amber-300' : 'bg-slate-50 border-slate-200' }}">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="text-xs">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md font-bold text-[10px] border {{ $lap->status === 'DIAJUKAN' ? 'bg-amber-500 text-white border-amber-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                {{ $lap->status }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md font-bold text-[10px] bg-rose-50 text-rose-800 border border-rose-200">
                                {{ $lap->jenis }}
                            </span>
                            <a href="{{ route('transaksi.show', $lap->detail->transaksi) }}" class="font-extrabold text-sky-700 hover:underline">
                                Nota {{ $lap->detail->transaksi->nomor_nota }}
                            </a>
                            <span class="font-bold text-slate-800">: {{ $lap->detail->jenis_pakaian }} ({{ $lap->detail->transaksi->pelanggan->nama }})</span>
                        </div>
                        <div class="text-slate-600 mt-1">
                            Temuan Petugas ({{ $lap->petugas?->nama }}): <strong>{{ $lap->keterangan }}</strong> •
                            Usulan Petugas: <strong>Rp {{ number_format($lap->usulan_nominal, 0, ',', '.') }}</strong>
                        </div>
                        @if($lap->kompensasi)
                            <div class="text-emerald-800 font-bold mt-1">
                                ✓ Disetujui: Rp {{ number_format($lap->kompensasi->nominal, 0, ',', '.') }} via {{ $lap->kompensasi->penyelesaian }}
                                ({{ $lap->kompensasi->kebijakan_snapshot }})
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('admin.insiden.setujui', $lap) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs shrink-0">
                        @csrf
                        <input type="number" step="500" min="0" name="nominal"
                            value="{{ $lap->kompensasi?->nominal ?? $lap->usulan_nominal }}" required
                            class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-bold focus:outline-none focus:ring-2 focus:ring-sky-500" placeholder="Nominal (Rp)">
                        <select name="penyelesaian" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <option value="POTONG_TAGIHAN" @selected($lap->kompensasi?->penyelesaian === 'POTONG_TAGIHAN')>POTONG_TAGIHAN</option>
                            <option value="TUNAI" @selected($lap->kompensasi?->penyelesaian === 'TUNAI')>TUNAI</option>
                        </select>
                        <input type="text" name="kebijakan_snapshot"
                            value="{{ $lap->kompensasi?->kebijakan_snapshot ?? 'Kebijakan Ganti Rugi ' . $lap->jenis }}" required
                            class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500" placeholder="Snapshot kebijakan">
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold transition cursor-pointer">
                            {{ $lap->status === 'DIAJUKAN' ? 'Setujui Kompensasi' : 'Perbarui Kompensasi' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="text-xs text-slate-500 py-3">Belum ada laporan insiden yang dicatat.</div>
        @endforelse
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- 2. Kelola Layanan & Versioning Tarif -->
    <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900">2. Layanan & Riwayat Versi Tarif</h2>
            <p class="text-[11px] text-slate-500">Perubahan harga hanya berlaku untuk nota baru. Seluruh nota lama tetap menggunakan tarif yang berlaku saat pakaian diterima.</p>
        </div>

        <div class="space-y-2.5">
            @foreach($layananList as $l)
                @php $aktif = $l->tarifAktifPada(); @endphp
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $l->nama }} ({{ $l->kecepatan }} • Basis {{ $l->basis_harga }})</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $l->aktif ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-200 text-slate-700 border-slate-300' }}">
                                {{ $l->aktif ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-500">
                            Tarif Aktif: <strong class="text-sky-700">Rp {{ number_format($aktif?->harga_satuan ?? 0, 0, ',', '.') }}/{{ $l->basis_harga }}</strong>
                            • Total Versi: {{ $l->tarifLayanan->count() }}
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <form action="{{ route('admin.layanan.tarif', $l) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            <input type="number" step="500" min="500" name="harga_satuan" value="{{ $aktif?->harga_satuan ?? 10000 }}" required
                                class="w-28 rounded-lg border border-slate-300 px-2.5 py-1 bg-white font-bold focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800 transition cursor-pointer">
                                Buat Versi Baru
                            </button>
                        </form>
                        <form action="{{ route('admin.layanan.toggle', $l) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer {{ $l->aktif ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                {{ $l->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tambah Layanan Baru -->
        <form action="{{ route('admin.layanan.store') }}" method="POST" class="pt-3 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs">
            @csrf
            <input type="text" name="nama" placeholder="Nama layanan..." required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
            <select name="basis_harga" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="KG">Basis KG</option>
                <option value="ITEM">Basis ITEM</option>
            </select>
            <select name="kecepatan" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="REGULER">REGULER</option>
                <option value="EXPRESS">EXPRESS</option>
            </select>
            <div class="flex gap-1">
                <input type="number" step="500" name="harga_satuan" placeholder="Tarif" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold transition cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>

    <!-- 3. Kebijakan Kredit Pelanggan & Master Voucher -->
    <div class="lg:col-span-6 space-y-6">
        <!-- Fasilitas Kredit Pelanggan -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">3. Kebijakan Fasilitas Kredit Pelanggan</h2>
                <p class="text-[11px] text-slate-500">Atur hak kredit dan batas plafon piutang untuk pengambilan cucian sebelum lunas (Kondisi Khusus #6).</p>
            </div>
            <div class="space-y-2">
                @foreach($pelangganList as $p)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <form action="{{ route('admin.pelanggan.kredit', $p) }}" method="POST" class="flex flex-wrap items-center justify-between gap-2">
                            @csrf
                            <div>
                                <div class="font-bold text-slate-900">{{ $p->nama }}</div>
                                <div class="text-[11px] text-slate-500 font-medium">
                                    {{ $p->telepon }} • Piutang Aktif: Rp {{ number_format($p->totalPiutangAktif(), 0, ',', '.') }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <select name="kredit_diizinkan" class="rounded-lg border border-slate-300 px-2 py-1 bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
                                    <option value="1" @selected($p->kredit_diizinkan)>Diizinkan</option>
                                    <option value="0" @selected(! $p->kredit_diizinkan)>Ditolak</option>
                                </select>
                                <input type="number" step="10000" min="0" name="batas_kredit" value="{{ (float)$p->batas_kredit }}"
                                    class="w-28 rounded-lg border border-slate-300 px-2 py-1 bg-white font-bold focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800 transition cursor-pointer">Simpan</button>
                            </div>
                        </form>
                        <details class="pt-1 border-t border-slate-200/80">
                            <summary class="text-[11px] font-bold text-sky-700 hover:text-sky-900 cursor-pointer">Edit Data Pelanggan</summary>
                            <form action="{{ route('admin.pelanggan.update', $p) }}" method="POST" class="mt-2 grid grid-cols-1 sm:grid-cols-4 gap-2">
                                @csrf
                                <input type="text" name="nama" value="{{ $p->nama }}" required placeholder="Nama" class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                <input type="text" name="telepon" value="{{ $p->telepon }}" required placeholder="Telepon" class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                <input type="text" name="alamat" value="{{ $p->alamat }}" required placeholder="Alamat" class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs cursor-pointer">Perbarui Data</button>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Master Voucher -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900">4. Kelola Voucher Diskon Sekali Pakai</h2>
            <form action="{{ route('admin.voucher.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs">
                @csrf
                <input type="text" name="nomor_voucher" placeholder="KODEVOUCHER" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 uppercase font-bold bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <input type="number" step="1000" min="1000" name="nilai" placeholder="Nilai (Rp)" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <input type="hidden" name="berlaku_mulai" value="{{ now()->subHour()->format('Y-m-d H:i:s') }}">
                <input type="date" name="berlaku_sampai" value="{{ now()->addMonth()->format('Y-m-d') }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold transition cursor-pointer">+ Voucher</button>
            </form>

            <div class="space-y-1.5 pt-2">
                @foreach($voucherList as $v)
                    <div class="text-xs bg-slate-50 px-3 py-2 rounded-lg border border-slate-200 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-extrabold text-slate-900">{{ $v->nomor_voucher }}</span>
                                <span class="text-slate-600 font-medium">• Rp {{ number_format($v->nilai, 0, ',', '.') }}</span>
                                <span class="text-slate-500 text-[11px]">• s.d. {{ $v->berlaku_sampai->format('d M Y') }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $v->validPada() ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                                    {{ $v->status === 'DIGUNAKAN' ? 'DIGUNAKAN (' . $v->penggunaan?->transaksi?->nomor_nota . ')' : ($v->validPada() ? 'AKTIF' : 'KEDALUWARSA') }}
                                </span>
                                @if($v->status !== 'DIGUNAKAN')
                                    <form action="{{ route('admin.voucher.hapus', $v) }}" method="POST" onsubmit="return confirm('Hapus voucher {{ $v->nomor_voucher }}?')">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if($v->status !== 'DIGUNAKAN')
                            <details>
                                <summary class="text-[11px] font-bold text-sky-700 hover:text-sky-900 cursor-pointer">Edit Nilai / Masa Berlaku</summary>
                                <form action="{{ route('admin.voucher.update', $v) }}" method="POST" class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    @csrf
                                    <input type="number" step="500" min="500" name="nilai" value="{{ (float) $v->nilai }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs font-bold">
                                    <input type="date" name="berlaku_sampai" value="{{ $v->berlaku_sampai->format('Y-m-d') }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs cursor-pointer">Simpan Voucher</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- 5. Kelola Akun Petugas -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs mt-6 space-y-4">
    <div>
        <h2 class="text-sm font-extrabold text-slate-900">5. Kelola Akun Petugas</h2>
        <p class="text-[11px] text-slate-500">Tambah akun staf baru atau aktifkan/nonaktifkan akses masuk petugas.</p>
    </div>

    <form action="{{ route('admin.petugas.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-5 gap-2 text-xs">
        @csrf
        <input type="text" name="nama" placeholder="Nama lengkap..." required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
        <input type="text" name="username" placeholder="Username login..." required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
        <input type="password" name="password" placeholder="Password (min. 6)" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
        <select name="peran" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
            <option value="PENERIMAAN">PENERIMAAN (Kasir)</option>
            <option value="PRODUKSI">PRODUKSI (Cuci)</option>
            <option value="KURIR">KURIR</option>
            <option value="ADMIN">ADMIN</option>
        </select>
        <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold transition cursor-pointer">+ Tambah Petugas</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
        @foreach($petugasList as $pt)
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2 text-xs">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $pt->nama }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200">{{ $pt->peran }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $pt->aktif ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                            {{ $pt->aktif ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Username: <code>{{ $pt->username }}</code></div>
                </div>
                @if($pt->id !== auth()->id())
                    <form action="{{ route('admin.petugas.toggle', $pt) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer {{ $pt->aktif ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                            {{ $pt->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                @else
                    <span class="text-[10px] font-bold text-slate-400">Akun Sedang Dipakai</span>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
