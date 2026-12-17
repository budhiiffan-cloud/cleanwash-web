@extends('layouts.app')

@section('title', 'Catat Transaksi Laundry Baru')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Catat Transaksi Laundry Baru</h1>
        <p class="text-xs text-slate-500 mt-0.5">
            Catat nota penerimaan, timbang pakaian, pasang voucher promo, dan terima uang muka (DP).
        </p>
    </div>
    <a href="{{ route('transaksi.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
        ← Kembali ke Daftar
    </a>
</div>

<form action="{{ route('transaksi.store') }}" method="POST" id="form-transaksi" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @csrf

    <!-- Left 8 Cols: Pelanggan & Detail Pakaian -->
    <div class="lg:col-span-8 space-y-6">
        <!-- Step 1: Pilih / Daftarkan Pelanggan -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-extrabold text-slate-900">1. Identitas Pelanggan & Cara Penerimaan</h2>
                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-bold">
                    <button type="button" id="btn-pelanggan-lama" onclick="setModePelanggan('lama')" class="px-3 py-1.5 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
                        Pilih Pelanggan Terdaftar
                    </button>
                    <button type="button" id="btn-pelanggan-baru" onclick="setModePelanggan('baru')" class="px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
                        + Pelanggan Baru
                    </button>
                </div>
            </div>

            <input type="hidden" name="mode_pelanggan" id="mode_pelanggan" value="{{ old('mode_pelanggan', 'lama') }}">

            <!-- Pilih Pelanggan Lama (Hanya Muncul saat Mode Pelanggan Terdaftar) -->
            <div id="box-pelanggan-lama" class="mb-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="select_id_pelanggan" class="block text-xs font-bold text-slate-700">Pilih Pelanggan Terdaftar</label>
                    <span id="info-filter-pelanggan" class="text-[11px] text-slate-500 font-medium"></span>
                </div>
                <input type="text" id="filter-pelanggan" oninput="filterPelanggan()" placeholder="Cari cepat berdasarkan nama atau nomor telepon..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                <select name="id_pelanggan" id="select_id_pelanggan" onchange="hitungUlangForm()" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    @foreach($pelangganList as $p)
                        <option value="{{ $p->id }}"
                            data-search="{{ strtolower($p->nama . ' ' . $p->telepon) }}"
                            data-lat="{{ $p->latitude ?? -7.8166 }}"
                            data-lng="{{ $p->longitude ?? 112.0114 }}"
                            @selected((string) old('id_pelanggan') === (string) $p->id)>
                            {{ $p->nama }} ({{ $p->telepon }}) : {{ $p->kredit_diizinkan ? 'Kredit Diizinkan (Batas Rp' . number_format($p->batas_kredit, 0, ',', '.') . ')' : 'Tunai' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Form Pendaftaran Pelanggan Baru (Hanya Muncul saat Mode Pelanggan Baru) -->
            <div id="box-pelanggan-baru" class="hidden space-y-4 mb-4 p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="flex items-center gap-2 text-xs font-bold text-sky-800">
                    <span class="w-2 h-2 rounded-full bg-sky-600"></span>
                    Pendaftaran Pelanggan Baru
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pelanggan Baru <span class="text-rose-600">*</span></label>
                        <input type="text" name="pelanggan_baru_nama" id="input-nama-baru" value="{{ old('pelanggan_baru_nama') }}" placeholder="Contoh: Ibu Rina S." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WhatsApp <span class="text-rose-600">*</span></label>
                        <input type="text" name="pelanggan_baru_telepon" id="input-telepon-baru" value="{{ old('pelanggan_baru_telepon') }}" placeholder="Contoh: 081234567890" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Alamat Lengkap / Nama Jalan <span class="text-rose-600">*</span>
                        <span class="font-normal text-slate-500 text-[11px]">(Ketik alamat, pin di peta otomatis berpindah)</span>
                    </label>
                    <div class="relative">
                        <input type="text" name="pelanggan_baru_alamat" id="input-alamat-baru" value="{{ old('pelanggan_baru_alamat') }}"
                            placeholder="Ketik nama jalan atau daerah, contoh: Jl. Dhoho / Sukorame / Mojoroto..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 pr-24 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <button type="button" onclick="cariAlamatDiPeta()" class="absolute right-1.5 top-1.5 px-3 py-1.5 rounded-md bg-sky-600 text-white text-[11px] font-bold hover:bg-sky-700 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                            Cari Alamat
                        </button>
                    </div>
                    <div id="status-geocoding" class="text-[11px] text-slate-500 mt-1 italic flex items-center gap-1.5">
                        <span>Ketik alamat pelanggan atau geser pin merah di peta untuk menetapkan titik antar pakaian.</span>
                    </div>
                </div>

                <!-- Peta Penentu Titik Lokasi Pelanggan (Map Picker) -->
                <div class="p-3 rounded-lg bg-white border border-sky-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="text-xs font-extrabold text-sky-900 flex items-center gap-1.5">
                            <span>Titik Lokasi Antar Pakaian Pelanggan</span>
                        </div>
                        <div class="flex items-center gap-2 text-[11px]">
                            <span class="text-slate-600 font-semibold">Koordinat:</span>
                            <input type="text" name="pelanggan_baru_lat" id="input-lat-baru" value="{{ old('pelanggan_baru_lat', '-7.8166') }}" readonly class="w-24 rounded bg-slate-100 border border-slate-300 px-2 py-0.5 text-center font-bold text-slate-700">
                            <input type="text" name="pelanggan_baru_lng" id="input-lng-baru" value="{{ old('pelanggan_baru_lng', '112.0114') }}" readonly class="w-24 rounded bg-slate-100 border border-slate-300 px-2 py-0.5 text-center font-bold text-slate-700">
                        </div>
                    </div>
                    <div id="map-picker-pelanggan" class="w-full h-64 rounded-lg border border-slate-300 z-10"></div>
                </div>
            </div>

            <!-- Cara Penerimaan (Selalu Ada untuk Pelanggan Lama maupun Baru) -->
            <div class="pt-3 border-t border-slate-100">
                <label class="block text-xs font-bold text-slate-700 mb-1">Cara Penerimaan Cucian</label>
                <select name="cara_penerimaan" id="select-cara-penerimaan" onchange="hitungUlangForm()" class="w-full sm:w-1/2 rounded-lg border border-slate-300 px-3 py-2.5 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <option value="LANGSUNG" @selected(old('cara_penerimaan', 'LANGSUNG') === 'LANGSUNG')>LANGSUNG (Datang ke Outlet)</option>
                    <option value="ANTAR_JEMPUT" @selected(old('cara_penerimaan') === 'ANTAR_JEMPUT')>ANTAR PAKAIAN (Diantar Kurir ke Alamat Pelanggan)</option>
                </select>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    Aturan ongkir Antar Pakaian: <strong>Gratis</strong> untuk jarak ≤ 2 km dari Outlet; lebih dari 2 km dikenakan <strong>Rp 3.000 per 1 km berikutnya</strong>.
                </p>
            </div>
        </div>

        <!-- Step 2: Detail Pakaian (1..*) -->
        @php
            $oldDetails = array_values(old('details', [[
                'id_layanan' => $layananList->first()?->id,
                'jenis_pakaian' => 'Pakaian Harian (Kemeja & Celana)',
                'kuantitas' => 4,
                'catatan' => '',
            ]]));
        @endphp
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">2. Rincian Pakaian & Layanan</h2>
                    <p class="text-[11px] text-slate-500">Tambahkan satu atau beberapa jenis cucian (pilihan tarif per kg atau per potong pakaian).</p>
                </div>
                <button type="button" onclick="tambahBarisDetail()" class="px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 text-xs font-bold hover:bg-sky-100 border border-sky-200 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500">
                    + Tambah Baris Detail
                </button>
            </div>

            <div id="container-detail" class="space-y-3">
                @foreach($oldDetails as $idx => $itemDetail)
                <div class="detail-row p-3.5 rounded-lg bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Layanan & Tarif Aktif</label>
                        <select name="details[{{ $idx }}][id_layanan]" onchange="hitungUlangForm()" class="select-layanan w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                            @foreach($layananList as $l)
                                @php $tarif = $l->tarifAktifPada(); @endphp
                                <option value="{{ $l->id }}"
                                    data-harga="{{ $tarif ? $tarif->harga_satuan : 0 }}"
                                    data-satuan="{{ $l->basis_harga }}"
                                    @selected((string) ($itemDetail['id_layanan'] ?? '') === (string) $l->id)>
                                    {{ $l->nama }} ({{ $l->kecepatan }}) : Rp{{ number_format($tarif ? $tarif->harga_satuan : 0, 0, ',', '.') }}/{{ $l->basis_harga }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Pakaian</label>
                        <input type="text" name="details[{{ $idx }}][jenis_pakaian]" value="{{ $itemDetail['jenis_pakaian'] ?? '' }}" required
                            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1"><span class="label-satuan">Berat (KG)</span></label>
                        <input type="number" step="0.1" min="0.1" name="details[{{ $idx }}][kuantitas]" value="{{ $itemDetail['kuantitas'] ?? 1 }}" oninput="hitungUlangForm()" required
                            class="input-kuantitas w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Khusus</label>
                        <input type="text" name="details[{{ $idx }}][catatan]" value="{{ $itemDetail['catatan'] ?? '' }}" placeholder="Opsional..."
                            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                    <div class="sm:col-span-1 flex sm:flex-col items-center sm:items-end justify-between gap-1">
                        <div class="text-[11px] font-bold text-slate-800 label-subtotal py-1">Rp 0</div>
                        <button type="button" onclick="hapusBarisDetail(this)" title="Hapus baris ini"
                            class="btn-hapus-detail px-2 py-1 rounded-md border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Right 4 Cols: Voucher, DP & Ringkasan Tagihan -->
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900">3. Voucher & Uang Muka (DP)</h2>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Voucher (Opsional)</label>
                <input type="text" name="nomor_voucher" id="input-voucher" value="{{ old('nomor_voucher') }}"
                    oninput="hitungUlangForm()" placeholder="Contoh: CLEANWASH10K"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs uppercase font-bold focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                <div class="mt-2 flex flex-wrap gap-1">
                    @foreach($voucherList as $v)
                        <button type="button" onclick="pilihVoucher('{{ $v->nomor_voucher }}', {{ $v->nilai }}, '{{ $v->validPada() ? 'VALID' : 'INVALID' }}')"
                            class="px-2 py-0.5 rounded-md text-[10px] font-bold border transition cursor-pointer {{ $v->validPada() ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                            {{ $v->nomor_voucher }} (Rp{{ number_format($v->nilai, 0, ',', '.') }} • {{ $v->validPada() ? 'AKTIF' : ($v->status === 'DIGUNAKAN' ? 'TERPAKAI' : 'EXPIRED') }})
                        </button>
                    @endforeach
                </div>
                <label class="inline-flex items-center gap-2 mt-2 text-[11px] text-slate-600">
                    <input type="checkbox" name="lanjut_tanpa_voucher" value="1" @checked(old('lanjut_tanpa_voucher')) class="rounded border-slate-300 focus:ring-sky-500">
                    <span>Tetap simpan nota jika kode voucher tidak berlaku</span>
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Uang Muka (DP)</label>
                    <input type="number" step="1" min="0" name="nominal_dp" id="input-dp" value="{{ old('nominal_dp', 0) }}"
                        oninput="hitungUlangForm()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                    <select name="metode_pembayaran" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                        <option value="TUNAI" @selected(old('metode_pembayaran', 'TUNAI') === 'TUNAI')>TUNAI</option>
                        <option value="QRIS" @selected(old('metode_pembayaran') === 'QRIS')>QRIS</option>
                        <option value="TRANSFER" @selected(old('metode_pembayaran') === 'TRANSFER')>TRANSFER</option>
                    </select>
                </div>
            </div>

            <!-- Live Calculation Box -->
            <div class="p-4 rounded-lg bg-slate-900 text-white space-y-2 text-xs border border-slate-800">
                <div class="flex justify-between text-slate-300">
                    <span>Subtotal Detail:</span>
                    <span id="summary-subtotal" class="font-bold text-white">Rp 28.000</span>
                </div>
                <div class="flex justify-between text-emerald-400">
                    <span>Estimasi Potongan Voucher:</span>
                    <span id="summary-voucher">- Rp 0</span>
                </div>
                <div class="flex justify-between text-slate-300">
                    <span>Ongkir (<span id="summary-jarak">Ambil Langsung</span>):</span>
                    <span id="summary-ongkir" class="font-bold text-sky-300">Rp 0</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-700 font-bold text-sm">
                    <span>Total Tagihan Jasa:</span>
                    <span id="summary-total" class="text-sky-300">Rp 28.000</span>
                </div>
                <div class="flex justify-between text-slate-300">
                    <span>Uang Muka (DP):</span>
                    <span id="summary-dp">Rp 0</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-700 font-extrabold text-sm">
                    <span>Sisa Tagihan:</span>
                    <span id="summary-sisa" class="text-amber-300">Rp 28.000</span>
                </div>
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-extrabold text-xs shadow-xs transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                Simpan Transaksi & Cetak Nota
            </button>
        </div>
    </div>
</form>

<script>
let detailIndex = {{ count($oldDetails) }};
const OUTLET_LAT = -7.8166;
const OUTLET_LNG = 112.0114;
const daftarVoucher = @json($voucherList->mapWithKeys(fn($v) => [$v->nomor_voucher => ['nilai' => (float)$v->nilai, 'valid' => $v->validPada()]]));

let mapPicker = null;
let markerPicker = null;
let geocodeTimer = null;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function initMapPicker() {
    if (mapPicker) {
        setTimeout(() => mapPicker.invalidateSize(), 150);
        return;
    }
    const defaultLat = parseFloat(document.getElementById('input-lat-baru').value) || -7.8166;
    const defaultLng = parseFloat(document.getElementById('input-lng-baru').value) || 112.0114;
    mapPicker = L.map('map-picker-pelanggan').setView([defaultLat, defaultLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(mapPicker);

    markerPicker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(mapPicker)
        .bindPopup('<b>Titik Lokasi Rumah Pelanggan</b><br>Ketik alamat atau geser pin merah ini').openPopup();

    markerPicker.on('dragend', function(e) {
        const pos = markerPicker.getLatLng();
        setKoordinatBaru(pos.lat, pos.lng);
        document.getElementById('status-geocoding').innerHTML = '<span class="text-emerald-700 font-semibold">📍 Titik pin telah disesuaikan secara manual.</span>';
    });

    mapPicker.on('click', function(e) {
        markerPicker.setLatLng(e.latlng);
        setKoordinatBaru(e.latlng.lat, e.latlng.lng);
        document.getElementById('status-geocoding').innerHTML = '<span class="text-emerald-700 font-semibold">📍 Titik pin telah disesuaikan lewat klik pada peta.</span>';
    });

    const inputAlamat = document.getElementById('input-alamat-baru');
    if (inputAlamat) {
        inputAlamat.addEventListener('input', debouncedCariAlamat);
    }
}

function setKoordinatBaru(lat, lng) {
    document.getElementById('input-lat-baru').value = lat.toFixed(6);
    document.getElementById('input-lng-baru').value = lng.toFixed(6);
    hitungUlangForm();
}

function debouncedCariAlamat() {
    clearTimeout(geocodeTimer);
    const q = (document.getElementById('input-alamat-baru').value || '').trim();
    const statusEl = document.getElementById('status-geocoding');
    if (!q || q.length < 3) {
        statusEl.innerHTML = '<span>💡 Ketik alamat lengkap (min. 3 karakter) untuk menentukan pin secara otomatis.</span>';
        return;
    }
    statusEl.innerHTML = '<span class="text-sky-600 animate-pulse font-semibold">🔍 Sedang mencari titik lokasi alamat di peta...</span>';
    geocodeTimer = setTimeout(() => {
        cariAlamatDiPeta(true);
    }, 700);
}

async function cariAlamatDiPeta(isAuto = false) {
    const q = (document.getElementById('input-alamat-baru').value || '').trim();
    if (!q) return;
    const statusEl = document.getElementById('status-geocoding');
    try {
        if (!isAuto) statusEl.innerHTML = '<span class="text-sky-600 animate-pulse font-semibold">🔍 Sedang mencari...</span>';
        const searchQuery = q.toLowerCase().includes('kediri') ? q : `${q}, Kediri`;
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchQuery)}&limit=1`);
        const data = await res.json();
        if (data && data.length > 0) {
            const lat = parseFloat(data[0].lat);
            const lng = parseFloat(data[0].lon);
            const ringkasAlamat = escapeHtml(data[0].display_name.split(',').slice(0, 3).join(', '));
            if (mapPicker && markerPicker) {
                mapPicker.setView([lat, lng], 16);
                markerPicker.setLatLng([lat, lng]);
                markerPicker.bindPopup(`<b>Titik Ditemukan:</b><br>${ringkasAlamat}`).openPopup();
            }
            setKoordinatBaru(lat, lng);
            statusEl.innerHTML = `<span class="text-emerald-600 font-bold">✓ Titik lokasi ditemukan:</span> <span class="text-slate-700">${ringkasAlamat}</span>`;
        } else {
            statusEl.innerHTML = `<span class="text-amber-600 font-medium">⚠️ Alamat belum ditemukan otomatis di OSM. Silakan klik atau geser pin merah ke lokasi tujuan.</span>`;
        }
    } catch (e) {
        statusEl.innerHTML = `<span class="text-slate-500">Ketik alamat atau geser pin langsung pada peta.</span>`;
    }
}

function setModePelanggan(mode) {
    document.getElementById('mode_pelanggan').value = mode;
    const boxLama = document.getElementById('box-pelanggan-lama');
    const boxBaru = document.getElementById('box-pelanggan-baru');
    const selectLama = document.getElementById('select_id_pelanggan');
    const inputNama = document.getElementById('input-nama-baru');
    const inputTelp = document.getElementById('input-telepon-baru');
    const inputAlamat = document.getElementById('input-alamat-baru');
    const btnLama = document.getElementById('btn-pelanggan-lama');
    const btnBaru = document.getElementById('btn-pelanggan-baru');

    if (mode === 'baru') {
        boxLama.classList.add('hidden');
        boxBaru.classList.remove('hidden');
        selectLama.disabled = true;
        inputNama.required = true;
        inputTelp.required = true;
        inputAlamat.required = true;

        btnBaru.className = 'px-3 py-1 rounded-md bg-white text-slate-900 shadow-2xs';
        btnLama.className = 'px-3 py-1 rounded-md text-slate-600';
        setTimeout(initMapPicker, 100);
    } else {
        boxLama.classList.remove('hidden');
        boxBaru.classList.add('hidden');
        selectLama.disabled = false;
        inputNama.required = false;
        inputTelp.required = false;
        inputAlamat.required = false;

        btnLama.className = 'px-3 py-1 rounded-md bg-white text-slate-900 shadow-2xs';
        btnBaru.className = 'px-3 py-1 rounded-md text-slate-600';
    }
    hitungUlangForm();
}

function pilihVoucher(kode, nilai, status) {
    document.getElementById('input-voucher').value = kode;
    hitungUlangForm();
}

function tambahBarisDetail() {
    const container = document.getElementById('container-detail');
    const firstRow = container.querySelector('.detail-row');
    const clone = firstRow.cloneNode(true);

    clone.querySelectorAll('select, input').forEach(el => {
        const name = el.getAttribute('name');
        if (name) {
            el.setAttribute('name', name.replace(/\[\d+\]/, `[${detailIndex}]`));
        }
        if (el.name.includes('jenis_pakaian')) el.value = 'Sepatu Sneakers / Item Lain';
        if (el.name.includes('kuantitas')) el.value = '1';
        if (el.name.includes('catatan')) el.value = '';
    });

    detailIndex++;
    container.appendChild(clone);
    perbaruiTombolHapus();
    hitungUlangForm();
}

function hapusBarisDetail(btn) {
    const container = document.getElementById('container-detail');
    const rows = container.querySelectorAll('.detail-row');
    if (rows.length <= 1) return;
    const row = btn.closest('.detail-row');
    if (row) {
        row.remove();
        perbaruiTombolHapus();
        hitungUlangForm();
    }
}

function perbaruiTombolHapus() {
    const rows = document.querySelectorAll('#container-detail .detail-row');
    const bolehHapus = rows.length > 1;
    rows.forEach(row => {
        const btn = row.querySelector('.btn-hapus-detail');
        if (btn) {
            btn.disabled = !bolehHapus;
            btn.classList.toggle('hidden', !bolehHapus);
        }
    });
}

function filterPelanggan() {
    const input = document.getElementById('filter-pelanggan');
    const select = document.getElementById('select_id_pelanggan');
    const info = document.getElementById('info-filter-pelanggan');
    if (!input || !select) return;

    const kata = input.value.trim().toLowerCase();
    let cocok = 0;
    let firstVisible = null;
    let selectedVisible = false;

    Array.from(select.options).forEach(opt => {
        const teks = (opt.getAttribute('data-search') || opt.textContent).toLowerCase();
        const match = !kata || teks.includes(kata);
        opt.hidden = !match;
        if (match) {
            cocok++;
            if (!firstVisible) firstVisible = opt;
            if (opt.selected) selectedVisible = true;
        }
    });

    if (!selectedVisible && firstVisible) {
        firstVisible.selected = true;
    }

    if (info) {
        info.textContent = kata ? `${cocok} pelanggan cocok` : `${select.options.length} pelanggan`;
    }
    hitungUlangForm();
}

function hitungJarakHaversineKm(lat1, lng1, lat2, lng2) {
    if ([lat1, lng1, lat2, lng2].some(v => Number.isNaN(v))) return 0;
    const toRad = deg => deg * Math.PI / 180;
    const earthRadiusKm = 6371.0;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return Math.round(earthRadiusKm * c * 100) / 100;
}

function hitungOngkir(cara, jarakKm) {
    if (cara !== 'ANTAR_JEMPUT' || jarakKm <= 2) {
        return 0;
    }
    return Math.ceil(jarakKm - 2) * 3000;
}

function formatRupiah(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function hitungUlangForm() {
    let subtotal = 0;
    document.querySelectorAll('.detail-row').forEach(row => {
        const sel = row.querySelector('.select-layanan');
        const opt = sel.options[sel.selectedIndex];
        const harga = parseFloat(opt.getAttribute('data-harga') || 0);
        const satuan = opt.getAttribute('data-satuan') || 'KG';
        const qtyInput = row.querySelector('.input-kuantitas');
        let qty = parseFloat(qtyInput.value || 0);

        row.querySelector('.label-satuan').textContent = satuan === 'KG' ? 'Berat (KG)' : 'Jumlah (ITEM)';
        qtyInput.min = satuan === 'KG' ? '0.01' : '1';
        qtyInput.step = satuan === 'KG' ? '0.01' : '1';
        if (satuan === 'ITEM' && qtyInput.value !== '' && (!Number.isInteger(qty) || qtyInput.value.includes('.') || qtyInput.value.includes(','))) {
            qty = Math.max(1, Math.round(qty || 1));
            qtyInput.value = String(qty);
        }

        const sub = Math.max(0, qty * harga);
        subtotal += sub;
        row.querySelector('.label-subtotal').textContent = formatRupiah(sub);
    });

    const kodeVoucher = (document.getElementById('input-voucher').value || '').trim().toUpperCase();
    let potongan = 0;
    if (kodeVoucher && daftarVoucher[kodeVoucher] && daftarVoucher[kodeVoucher].valid) {
        potongan = Math.min(subtotal, daftarVoucher[kodeVoucher].nilai);
    }

    const cara = document.getElementById('select-cara-penerimaan')?.value || 'LANGSUNG';
    const mode = document.getElementById('mode_pelanggan')?.value || 'lama';
    let targetLat = OUTLET_LAT;
    let targetLng = OUTLET_LNG;

    if (mode === 'baru') {
        targetLat = parseFloat(document.getElementById('input-lat-baru')?.value || OUTLET_LAT);
        targetLng = parseFloat(document.getElementById('input-lng-baru')?.value || OUTLET_LNG);
    } else {
        const selPelanggan = document.getElementById('select_id_pelanggan');
        const optPelanggan = selPelanggan?.options[selPelanggan.selectedIndex];
        if (optPelanggan) {
            targetLat = parseFloat(optPelanggan.dataset.lat || OUTLET_LAT);
            targetLng = parseFloat(optPelanggan.dataset.lng || OUTLET_LNG);
        }
    }

    const jarakKm = cara === 'ANTAR_JEMPUT'
        ? hitungJarakHaversineKm(OUTLET_LAT, OUTLET_LNG, targetLat, targetLng)
        : 0;
    const ongkir = hitungOngkir(cara, jarakKm);

    const total = Math.max(0, subtotal - potongan + ongkir);
    const dp = parseFloat(document.getElementById('input-dp').value || 0);
    const sisa = Math.max(0, total - dp);

    const summaryJarak = document.getElementById('summary-jarak');
    const summaryOngkir = document.getElementById('summary-ongkir');
    if (summaryJarak && summaryOngkir) {
        if (cara !== 'ANTAR_JEMPUT') {
            summaryJarak.textContent = 'Ambil Langsung';
            summaryOngkir.textContent = 'Rp 0';
        } else {
            const jarakLabel = jarakKm.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            summaryJarak.textContent = `${jarakLabel} km`;
            summaryOngkir.textContent = ongkir > 0 ? `+ ${formatRupiah(ongkir)}` : 'Gratis (≤ 2 km)';
        }
    }

    document.getElementById('summary-subtotal').textContent = formatRupiah(subtotal);
    document.getElementById('summary-voucher').textContent = '- ' + formatRupiah(potongan);
    document.getElementById('summary-total').textContent = formatRupiah(total);
    document.getElementById('summary-dp').textContent = formatRupiah(dp);
    document.getElementById('summary-sisa').textContent = formatRupiah(sisa);
}

document.addEventListener('DOMContentLoaded', () => {
    setModePelanggan(document.getElementById('mode_pelanggan').value || 'lama');
    filterPelanggan();
    perbaruiTombolHapus();
    hitungUlangForm();
});
</script>
@endsection
