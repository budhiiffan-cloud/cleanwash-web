@extends('layouts.app')

@section('title', 'Pengantaran & Peta Navigasi Kurir')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Manajemen Pengantaran & Peta Navigasi Kurir</h1>
        <p class="text-xs text-slate-500 mt-0.5">
            Pilih paket pengantaran untuk melihat titik antar pelanggan, rute jalan tercepat, estimasi jarak, dan panduan belokan.
        </p>
    </div>
    <div class="flex items-center gap-2">
        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold cursor-pointer select-none">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Live Monitor</span>
            <span id="countdown-refresh" class="text-emerald-700 font-mono text-[11px] font-bold">(20s)</span>
            <input type="checkbox" id="toggle-auto-refresh" checked class="hidden">
        </label>
        <button type="button" onclick="window.location.reload()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1 shadow-2xs cursor-pointer">
            <span>🔄 Refresh</span>
        </button>
    </div>
</div>

<!-- In-App Interactive Map & Route Guidance Box -->
<div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs mb-6 grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-8">
        <div id="map-kurir" class="w-full h-96 rounded-lg border border-slate-200 z-10"></div>
    </div>
    <div class="lg:col-span-4 flex flex-col justify-between bg-slate-900 text-white rounded-lg p-4 text-xs border border-slate-800">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-sky-950 text-sky-300 font-bold text-[11px] mb-2 border border-sky-800/60">
                Panduan Rute Kurir
            </div>
            <h2 id="nav-judul" class="text-base font-extrabold text-white">Pilih Paket Pengantaran</h2>
            <p id="nav-alamat" class="text-slate-300 text-xs mt-1">
                Klik tombol <strong>"Arahkan Rute di Peta"</strong> pada salah satu paket di bawah untuk menampilkan petunjuk jalan dari Outlet ke lokasi pelanggan.
            </p>

            <div class="grid grid-cols-2 gap-2 my-3 p-3 rounded-lg bg-slate-800 border border-slate-700">
                <div>
                    <div class="text-[10px] text-slate-400 uppercase font-bold">Estimasi Jarak</div>
                    <div id="nav-jarak" class="text-sm font-extrabold text-sky-300">- km</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 uppercase font-bold">Waktu Tempuh</div>
                    <div id="nav-waktu" class="text-sm font-extrabold text-emerald-300">- menit</div>
                </div>
            </div>

            <div class="text-[11px] font-bold text-slate-300 mb-1.5">Panduan Belokan Langkah demi Langkah:</div>
            <div id="nav-instruksi" class="max-h-44 overflow-y-auto space-y-1.5 pr-1 text-[11px] text-slate-300">
                <div class="p-2 rounded bg-slate-800/70 text-slate-400">
                    Belum ada paket yang dipilih. Klik salah satu paket di daftar bawah.
                </div>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-slate-800 text-[11px] text-slate-400 space-y-2">
            <form id="form-simpan-titik" method="POST" action="" class="hidden bg-slate-800 p-2.5 rounded-lg border border-sky-500/40 space-y-2">
                @csrf
                <div class="text-sky-300 font-bold text-[11px]">Ubah Titik Lokasi Pelanggan Ini (Klik Peta atau Geser Pin):</div>
                <div class="grid grid-cols-2 gap-1.5">
                    <input type="text" name="latitude" id="edit-lat" readonly class="rounded-md bg-slate-900 border border-slate-700 px-2 py-1 text-white font-bold text-center">
                    <input type="text" name="longitude" id="edit-lng" readonly class="rounded-md bg-slate-900 border border-slate-700 px-2 py-1 text-white font-bold text-center">
                </div>
                <button type="submit" class="w-full py-1.5 rounded-md bg-sky-500 hover:bg-sky-400 text-slate-950 font-extrabold text-xs transition cursor-pointer">
                    Simpan Titik Lokasi Baru
                </button>
            </form>
            <div class="flex items-center justify-between">
                <span>Outlet: Jl. Brawijaya, Kediri</span>
                <button type="button" onclick="resetKeOutlet()" class="text-sky-400 hover:underline font-bold cursor-pointer">Reset Peta</button>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left 4 Cols: Form Jadwalkan Pengantaran Baru (Khusus Kasir / Admin) -->
    @if(auth()->user()->cekHakAkses('PENERIMAAN'))
    <div class="lg:col-span-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1">Jadwalkan Pengantaran Baru</h2>
            <p class="text-[11px] text-slate-500 mb-4">
                Pilih satu kurir dan satu atau beberapa transaksi yang siap diantar.
            </p>

            <form action="{{ route('pengantaran.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Kurir Bertugas</label>
                    <select name="id_kurir" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        @foreach($kurirList as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Paket Cucian Siap Antar</label>
                    <div class="max-h-52 overflow-y-auto space-y-1.5 p-2.5 rounded-lg border border-slate-200 bg-slate-50">
                        @forelse($transaksiSiapAntar as $trx)
                            <label class="flex items-start gap-2 p-2 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-sky-400">
                                <input type="checkbox" name="id_transaksi[]" value="{{ $trx->id }}" class="mt-0.5 rounded border-slate-300 focus:ring-sky-500">
                                <div>
                                    <div class="font-bold text-slate-800">{{ $trx->nomor_nota }} : {{ $trx->pelanggan->nama }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $trx->pelanggan->alamat }}</div>
                                    <div class="text-[10px] font-semibold {{ $trx->semuaDetailTuntas() ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $trx->semuaDetailTuntas() ? '✓ Produksi Selesai' : 'Sedang Diproses' }} • Sisa: Rp{{ number_format($trx->sisaTagihan(), 0, ',', '.') }}
                                    </div>
                                </div>
                            </label>
                        @empty
                            <div class="text-[11px] text-slate-500 py-2 text-center">Semua transaksi sedang dalam jadwal aktif atau sudah selesai diantar.</div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan Rute / Pengantaran</label>
                    <input type="text" name="catatan" placeholder="Contoh: Rute Kediri Kota..." class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-400">
                    Simpan Jadwal Pengantaran
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- Right Cols: Daftar Perjalanan & Item Pengantaran -->
    <div class="{{ auth()->user()->cekHakAkses('PENERIMAAN') ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-4">
        @forelse($pengantaranList as $antar)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-200">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-extrabold text-slate-900">Perjalanan #{{ $antar->id }}</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border
                                @if($antar->status === 'DITERIMA') bg-emerald-50 text-emerald-800 border-emerald-200
                                @elseif($antar->status === 'GAGAL') bg-rose-50 text-rose-800 border-rose-200
                                @elseif($antar->status === 'SELESAI_SEBAGIAN') bg-amber-50 text-amber-800 border-amber-200
                                @else bg-sky-50 text-sky-800 border-sky-200 @endif">
                                Status: {{ $antar->status }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5 font-medium">
                            Kurir: <strong class="text-slate-800">{{ $antar->kurir->nama }}</strong> • Jadwal: {{ $antar->jadwal->format('d M Y H:i') }}
                        </div>
                    </div>

                    @php
                        $totalCod = $antar->totalCodTerkumpul();
                    @endphp
                    @if($totalCod > 0)
                        <div class="flex items-center gap-2 self-start sm:self-center">
                            @if($antar->setoran_kasir_diterima)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold shadow-2xs">
                                    <span class="text-emerald-600">✓</span> Setoran COD Rp{{ number_format($totalCod, 0, ',', '.') }} Sudah Masuk Kasir
                                </span>
                            @elseif(auth()->user()->cekHakAkses('PENERIMAAN'))
                                <form action="{{ route('pengantaran.terima-setoran', $antar) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-2xs transition cursor-pointer">
                                        <span>💰 Terima Setoran COD: Rp{{ number_format($totalCod, 0, ',', '.') }}</span>
                                    </button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-xs font-bold shadow-2xs">
                                    Menunggu konfirmasi setoran kasir (Rp{{ number_format($totalCod, 0, ',', '.') }})
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-3 space-y-3">
                    @foreach($antar->detailPengantaran as $item)
                        @php
                            $lat = (float) ($item->latitude ?? $item->transaksi->pelanggan->latitude ?? -7.8085);
                            $lng = (float) ($item->longitude ?? $item->transaksi->pelanggan->longitude ?? 112.0132);
                        @endphp
                        <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 hover:border-sky-300 transition">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border
                                            @if($item->status_item === 'DITERIMA') bg-emerald-50 text-emerald-800 border-emerald-200
                                            @elseif($item->status_item === 'GAGAL') bg-rose-50 text-rose-800 border-rose-200
                                            @else bg-slate-100 text-slate-800 border-slate-200 @endif">
                                            {{ $item->status_item }}
                                        </span>
                                        <a href="{{ route('transaksi.show', $item->transaksi) }}" class="font-extrabold text-xs text-sky-700 hover:underline">
                                            {{ $item->transaksi->nomor_nota }}
                                        </a>
                                        <span class="text-xs font-bold text-slate-800">: {{ $item->transaksi->pelanggan->nama }}</span>
                                        <button type="button"
                                            onclick="arahkanKeTitik({{ $lat }}, {{ $lng }}, @js($item->transaksi->nomor_nota . ' : ' . $item->transaksi->pelanggan->nama), @js($item->alamat_snapshot), @js(route('pengantaran.item.koordinat', $item)))"
                                            class="px-2.5 py-1 rounded-md bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold shadow-2xs transition cursor-pointer">
                                            Arahkan di Peta
                                        </button>
                                        @php
                                            $cleanTelp = preg_replace('/[^0-9]/', '', $item->transaksi->pelanggan->telepon ?? '');
                                            if (str_starts_with($cleanTelp, '0')) {
                                                $cleanTelp = '62' . substr($cleanTelp, 1);
                                            }
                                        @endphp
                                        <a href="https://wa.me/{{ $cleanTelp }}?text={{ urlencode('Halo Kak ' . $item->transaksi->pelanggan->nama . ', kami dari CleanWash mengonfirmasi paket cucian (' . $item->transaksi->nomor_nota . ') sedang dalam proses pengantaran kurir.') }}"
                                            target="_blank"
                                            class="px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold shadow-2xs transition inline-flex items-center gap-1 cursor-pointer">
                                            <span>💬 WA</span>
                                        </a>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        Alamat: {{ $item->alamat_snapshot }} ({{ number_format($lat, 4) }}, {{ number_format($lng, 4) }})
                                        @if($item->id_upaya_sebelumnya)
                                            • <span class="text-amber-700 font-semibold">Upaya Ulang dari Item #{{ $item->id_upaya_sebelumnya }}</span>
                                        @endif
                                    </div>
                                    @if($item->alasan_gagal)
                                        <div class="text-[11px] text-rose-700 font-semibold mt-1">
                                            Alasan Gagal: {{ $item->alasan_gagal }}
                                        </div>
                                    @endif
                                </div>

                                <!-- Form Update Status Item -->
                                <form action="{{ route('pengantaran.item.status', $item) }}" method="POST" class="flex flex-wrap items-center gap-1.5 text-xs">
                                    @csrf
                                    <select name="status_item" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
                                        @foreach(['MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN', 'DITERIMA', 'GAGAL'] as $st)
                                            <option value="{{ $st }}" @selected($item->status_item === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="alasan_gagal" value="{{ $item->alasan_gagal }}"
                                        placeholder="Alasan jika gagal..." class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white w-36 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800 transition cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </div>

                            @if(auth()->user()->cekHakAkses('PENERIMAAN') && $item->status_item === 'GAGAL' && ! $item->upayaBerikutnya)
                                <form action="{{ route('pengantaran.item.reschedule', $item) }}" method="POST" class="mt-3 pt-3 border-t border-rose-200 flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    <span class="font-bold text-rose-800">Jadwalkan Ulang Paket Gagal:</span>
                                    <select name="id_kurir" class="rounded-lg border border-rose-300 px-2 py-1 bg-white focus:outline-none focus:ring-2 focus:ring-rose-400">
                                        @foreach($kurirList as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                    <input type="datetime-local" name="jadwal" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" required
                                        class="rounded-lg border border-rose-300 px-2 py-1 bg-white focus:outline-none focus:ring-2 focus:ring-rose-400">
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700 transition cursor-pointer">
                                        Buat Jadwal Baru
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                Belum ada jadwal pengantaran tercatat.
            </div>
        @endforelse

        @if($pengantaranList->hasPages())
            <div class="pt-2">
                {{ $pengantaranList->links() }}
            </div>
        @endif
    </div>
</div>

<script>
const outletCoords = [-7.8166, 112.0114]; // Outlet CleanWash Kediri
let map, routeLayer, destMarker;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    map = L.map('map-kurir').setView(outletCoords, 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    L.marker(outletCoords)
        .addTo(map)
        .bindPopup('<b>🏪 Outlet CleanWash Kediri</b><br>Titik Keberangkatan Kurir')
        .openPopup();

    map.on('click', function(e) {
        if (!destMarker) return;
        destMarker.setLatLng(e.latlng);
        document.getElementById('edit-lat').value = e.latlng.lat.toFixed(6);
        document.getElementById('edit-lng').value = e.latlng.lng.toFixed(6);
    });
});

function resetKeOutlet() {
    if (routeLayer) map.removeLayer(routeLayer);
    if (destMarker) map.removeLayer(destMarker);
    document.getElementById('form-simpan-titik').classList.add('hidden');
    map.setView(outletCoords, 14);
}

async function arahkanKeTitik(lat, lng, judul, alamat, actionUrl) {
    document.getElementById('nav-judul').textContent = judul;
    document.getElementById('nav-alamat').textContent = alamat;

    const formTitik = document.getElementById('form-simpan-titik');
    if (actionUrl) {
        formTitik.action = actionUrl;
        formTitik.classList.remove('hidden');
        document.getElementById('edit-lat').value = Number(lat).toFixed(6);
        document.getElementById('edit-lng').value = Number(lng).toFixed(6);
    }

    if (routeLayer) map.removeLayer(routeLayer);
    if (destMarker) map.removeLayer(destMarker);

    destMarker = L.marker([lat, lng], { draggable: true })
        .addTo(map)
        .bindPopup(`<b>📦 ${escapeHtml(judul)}</b><br>${escapeHtml(alamat)}<br><i>(Geser pin atau klik peta untuk ubah titik)</i>`)
        .openPopup();

    destMarker.on('dragend', function() {
        const pos = destMarker.getLatLng();
        document.getElementById('edit-lat').value = pos.lat.toFixed(6);
        document.getElementById('edit-lng').value = pos.lng.toFixed(6);
    });

    const url = `https://router.project-osrm.org/route/v1/driving/${outletCoords[1]},${outletCoords[0]};${lng},${lat}?overview=full&geometries=geojson&steps=true`;
    try {
        const res = await fetch(url);
        const data = await res.json();
        if (data.routes && data.routes.length > 0) {
            const route = data.routes[0];
            const coords = route.geometry.coordinates.map(c => [c[1], c[0]]);
            routeLayer = L.polyline(coords, { color: '#0284c7', weight: 5, opacity: 0.85 }).addTo(map);
            map.fitBounds(routeLayer.getBounds(), { padding: [40, 40] });

            const km = (route.distance / 1000).toFixed(2);
            const menit = Math.max(1, Math.round(route.duration / 60));
            document.getElementById('nav-jarak').textContent = `${km} km`;
            document.getElementById('nav-waktu').textContent = `${menit} menit`;

            const steps = route.legs[0].steps || [];
            const box = document.getElementById('nav-instruksi');
            box.innerHTML = steps.map((s, idx) => {
                const namaJalan = escapeHtml(s.name || 'jalan utama');
                const jarakStep = Math.round(s.distance);
                return `<div class="p-2 rounded bg-slate-800 border border-slate-700">
                    <span class="font-bold text-sky-300">${idx + 1}.</span> Ikuti <b>${namaJalan}</b> sejauh <b>${jarakStep} m</b>
                </div>`;
            }).join('');
        }
    } catch (e) {
        routeLayer = L.polyline([outletCoords, [lat, lng]], { color: '#0284c7', weight: 4, dashArray: '6,6' }).addTo(map);
        map.fitBounds(routeLayer.getBounds(), { padding: [40, 40] });
    }
}

// Live Monitoring: Auto-Refresh Status Pengantaran Realtime
let countdownSeconds = 20;
let autoRefreshActive = true;
const countdownDisplay = document.getElementById('countdown-refresh');
const autoRefreshCheckbox = document.getElementById('toggle-auto-refresh');

if (autoRefreshCheckbox) {
    autoRefreshCheckbox.addEventListener('change', (e) => {
        autoRefreshActive = e.target.checked;
        if (countdownDisplay) {
            countdownDisplay.textContent = autoRefreshActive ? `(${countdownSeconds}s)` : '(Pause)';
        }
    });
}

setInterval(() => {
    if (!autoRefreshActive) return;
    countdownSeconds--;
    if (countdownDisplay) {
        countdownDisplay.textContent = `(${countdownSeconds}s)`;
    }
    if (countdownSeconds <= 0) {
        const isInteracting = document.activeElement && 
            (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'SELECT' || document.activeElement.tagName === 'TEXTAREA');
        if (!isInteracting) {
            window.location.reload();
        } else {
            countdownSeconds = 15;
        }
    }
}, 1000);
</script>
@endsection
