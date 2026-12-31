@extends('layouts.app')

@section('title', 'Buku Alamat Pengiriman | KamaKu')
@section('description', 'Kelola daftar alamat pengiriman dan pilih alamat utama untuk pesanan pre-order KamaKu.')

@section('content')
@php
    $kelasInput = 'mt-1 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';
    $kelasReadonly = 'mt-1 min-h-11 w-full border border-garis bg-shibori-muda px-3 text-sm text-tinta focus:outline-none';
    $selectedDestinationId = old('rajaongkir_destination_id', $editingAddress?->rajaongkir_destination_id);
    $fromParam = old('from', request('from'));
@endphp

<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-4">
        <div>
            <nav aria-label="Breadcrumb" class="text-xs text-badan">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Home</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('customer.orders.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Akun</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="font-medium text-tinta">Buku Alamat</li>
                </ol>
            </nav>
            <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Buku Alamat Pengiriman</h1>
            <p class="mt-1 text-sm text-badan">Cari kelurahan atau 5 digit kode pos untuk mengisi wilayah pengiriman secara otomatis dan menghitung ongkos kirim.</p>
        </div>

        <a href="{{ route('customer.checkout.index') }}" class="inline-flex min-h-11 items-center border border-shibori px-4 text-sm font-medium text-shibori hover:bg-shibori-muda">
            Kembali ke Checkout
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            <p class="font-medium">Periksa kembali isian alamat kamu:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div role="status" class="border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1.15fr_1fr]">
        {{-- Daftar Alamat Tersimpan --}}
        <section aria-labelledby="daftar-alamat-heading" class="space-y-4">
            <h2 id="daftar-alamat-heading" class="font-serif text-xl font-semibold text-tinta">
                Daftar Alamat Tersimpan ({{ $addresses->count() }})
            </h2>

            @forelse ($addresses as $addr)
                <article class="border {{ $addr->is_default ? 'border-shibori bg-shibori-muda' : 'border-garis bg-white' }} p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-medium text-tinta">{{ $addr->label_alamat }}</h3>
                                @if ($addr->is_default)
                                    <span class="border border-shibori bg-white px-2 py-0.5 text-[11px] font-medium text-shibori">Alamat Utama</span>
                                @endif
                                @if (! $addr->rajaongkir_destination_id)
                                    <span class="border border-red-800 bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-950">Belum terhubung RajaOngkir</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm font-medium text-tinta">{{ $addr->nama_penerima }} <span class="font-normal tabular-nums text-badan">({{ $addr->no_telepon }})</span></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            @if (! $addr->is_default)
                                <form method="POST" action="{{ route('customer.addresses.set-default', $addr) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="min-h-11 border border-shibori bg-white px-3 font-medium text-shibori hover:bg-shibori hover:text-white">
                                        Jadikan Utama
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('customer.addresses.index', array_filter(['edit' => $addr->id, 'from' => $fromParam])) }}#form-alamat"
                               class="inline-flex min-h-11 items-center border border-slate-500 bg-white px-3 font-medium text-tinta hover:bg-shibori-muda">
                                Ubah
                            </a>

                            <form method="POST" action="{{ route('customer.addresses.destroy', $addr) }}"
                                  onsubmit="return confirm('Hapus alamat {{ $addr->label_alamat }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-11 border border-red-800 bg-white px-3 font-medium text-red-800 hover:bg-red-800 hover:text-white">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="mt-3 border-t border-garis pt-3 text-xs leading-relaxed text-badan">
                        {{ $addr->alamat_rincian }}, Kel. {{ $addr->kelurahan_desa }}, Kec. {{ $addr->kecamatan }},
                        {{ $addr->kota_kabupaten }}, {{ $addr->provinsi }} <strong class="font-mono tabular-nums text-tinta">{{ $addr->kode_pos }}</strong>
                    </p>
                </article>
            @empty
                <div class="border border-garis bg-white p-8 text-center">
                    <p class="font-serif text-lg font-semibold text-tinta">Belum ada alamat tersimpan</p>
                    <p class="mt-1 text-sm text-badan">Tambahkan alamat pengiriman pertamamu melalui formulir di samping.</p>
                </div>
            @endforelse
        </section>

        {{-- Form Tambah / Edit Alamat --}}
        <section id="form-alamat" aria-labelledby="form-alamat-heading" class="h-fit border border-garis bg-white p-4 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 id="form-alamat-heading" class="font-serif text-xl font-semibold text-tinta">
                        {{ $editingAddress ? 'Ubah Alamat: ' . $editingAddress->label_alamat : 'Tambah Alamat Baru' }}
                    </h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>
                </div>
                @if ($editingAddress)
                    <a href="{{ route('customer.addresses.index', array_filter(['from' => $fromParam])) }}" class="inline-flex min-h-11 items-center text-sm text-badan underline underline-offset-4 hover:text-tinta">
                        Batal Edit
                    </a>
                @endif
            </div>

            <p class="mt-3 text-xs text-badan">Isian bertanda <span aria-hidden="true" class="text-red-700">*</span><span class="sr-only">bintang</span> wajib diisi.</p>

            <form id="address-form"
                  method="POST"
                  action="{{ $editingAddress ? route('customer.addresses.update', $editingAddress) : route('customer.addresses.store') }}"
                  class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                @if ($editingAddress)
                    @method('PUT')
                @endif
                <input type="hidden" name="from" value="{{ $fromParam }}">
                <input type="hidden" id="rajaongkir_destination_id" name="rajaongkir_destination_id" value="{{ $selectedDestinationId }}">

                <div>
                    <label for="label_alamat" class="block text-sm font-medium text-tinta">Label Alamat <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="label_alamat" name="label_alamat" type="text" required placeholder="Rumah / Kantor / Kos"
                           value="{{ old('label_alamat', $editingAddress?->label_alamat) }}"
                           class="{{ $kelasInput }}">
                </div>

                <div>
                    <label for="nama_penerima" class="block text-sm font-medium text-tinta">Nama Penerima <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="nama_penerima" name="nama_penerima" type="text" required autocomplete="name"
                           value="{{ old('nama_penerima', $editingAddress?->nama_penerima ?? auth()->user()?->name) }}"
                           class="{{ $kelasInput }}">
                </div>

                <div class="sm:col-span-2">
                    <label for="no_telepon" class="block text-sm font-medium text-tinta">Nomor Telepon / WA <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="no_telepon" name="no_telepon" type="tel" required autocomplete="tel" placeholder="08xxxxxxxxxx"
                           value="{{ old('no_telepon', $editingAddress?->no_telepon) }}"
                           class="{{ $kelasInput }} tabular-nums">
                </div>

                <div class="relative sm:col-span-2">
                    <label for="destination_search" class="block text-sm font-medium text-tinta">Cari Kelurahan atau Kode Pos <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="destination_search"
                           type="text"
                           autocomplete="off"
                           role="combobox"
                           aria-autocomplete="list"
                           aria-expanded="false"
                           aria-controls="destination-suggestions"
                           aria-describedby="destination-status"
                           data-endpoint="{{ route('api.shipping.destinations') }}"
                           placeholder="{{ $selectedDestinationId ? 'Ketik untuk mengganti kelurahan / kode pos...' : 'Contoh: Dago atau 40135' }}"
                           class="{{ $kelasInput }}">
                    <div id="destination-suggestions"
                         role="listbox"
                         class="absolute left-0 right-0 z-30 mt-1 hidden max-h-56 overflow-y-auto border border-slate-500 bg-white"></div>

                    @if ($selectedDestinationId)
                        <p id="destination-status" role="status" class="mt-1.5 text-xs text-emerald-950">
                            Wilayah terhubung ke RajaOngkir (ID #{{ $selectedDestinationId }}). Ketik di kolom di atas jika ingin mengganti.
                        </p>
                    @elseif ($editingAddress)
                        <p id="destination-status" role="status" class="mt-1.5 text-xs text-red-800">
                            Alamat ini belum terhubung ke RajaOngkir. Cari kelurahan atau kode pos lalu pilih dari daftar saran.
                        </p>
                    @else
                        <p id="destination-status" role="status" class="mt-1.5 text-xs text-badan">
                            Ketik minimal 3 huruf nama kelurahan atau 5 digit kode pos, lalu pilih dari daftar saran.
                        </p>
                    @endif

                    @error('rajaongkir_destination_id')
                        <p class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="provinsi" class="block text-sm font-medium text-tinta">Provinsi <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="provinsi" name="provinsi" type="text" required readonly
                           value="{{ old('provinsi', $editingAddress?->provinsi) }}"
                           class="{{ $kelasReadonly }}">
                </div>

                <div>
                    <label for="kota_kabupaten" class="block text-sm font-medium text-tinta">Kota / Kabupaten <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="kota_kabupaten" name="kota_kabupaten" type="text" required readonly
                           value="{{ old('kota_kabupaten', $editingAddress?->kota_kabupaten) }}"
                           class="{{ $kelasReadonly }}">
                </div>

                <div>
                    <label for="kecamatan" class="block text-sm font-medium text-tinta">Kecamatan <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="kecamatan" name="kecamatan" type="text" required readonly
                           value="{{ old('kecamatan', $editingAddress?->kecamatan) }}"
                           class="{{ $kelasReadonly }}">
                </div>

                <div>
                    <label for="kelurahan_desa" class="block text-sm font-medium text-tinta">Kelurahan / Desa <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="kelurahan_desa" name="kelurahan_desa" type="text" required readonly
                           value="{{ old('kelurahan_desa', $editingAddress?->kelurahan_desa) }}"
                           class="{{ $kelasReadonly }}">
                </div>

                <div class="sm:col-span-2">
                    <label for="kode_pos" class="block text-sm font-medium text-tinta">Kode Pos <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="kode_pos" name="kode_pos" type="text" required readonly
                           value="{{ old('kode_pos', $editingAddress?->kode_pos) }}"
                           class="{{ $kelasReadonly }} font-mono tabular-nums">
                </div>

                <div class="sm:col-span-2">
                    <label for="alamat_rincian" class="block text-sm font-medium text-tinta">Detail Jalan, Nomor Rumah, RT/RW, Patokan <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea id="alamat_rincian" name="alamat_rincian" rows="3" required placeholder="Jl. Riau No. 114, RT 02/RW 05"
                              class="mt-1 w-full border border-slate-500 bg-white px-3 py-2 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">{{ old('alamat_rincian', $editingAddress?->alamat_rincian) }}</textarea>
                </div>

                <div class="flex min-h-11 items-center gap-2 sm:col-span-2">
                    <input id="is_default" name="is_default" type="checkbox" value="1" class="h-4 w-4 accent-shibori"
                           {{ old('is_default', $editingAddress?->is_default) ? 'checked' : '' }}>
                    <label for="is_default" class="text-sm text-badan">Jadikan alamat utama pengiriman</label>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center bg-shibori px-5 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                        {{ $editingAddress ? 'Simpan Perubahan Alamat' : 'Simpan Alamat Baru' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('address-form');
    const searchInput = document.getElementById('destination_search');
    const hiddenIdInput = document.getElementById('rajaongkir_destination_id');
    const suggestionsBox = document.getElementById('destination-suggestions');
    const statusEl = document.getElementById('destination-status');
    const fieldProvinsi = document.getElementById('provinsi');
    const fieldKota = document.getElementById('kota_kabupaten');
    const fieldKecamatan = document.getElementById('kecamatan');
    const fieldKelurahan = document.getElementById('kelurahan_desa');
    const fieldKodePos = document.getElementById('kode_pos');

    if (!form || !searchInput || !hiddenIdInput || !suggestionsBox || !statusEl) {
        return;
    }

    const endpoint = searchInput.dataset.endpoint;
    const cache = new Map();
    const keepUpper = new Set(['DKI', 'DI', 'DIY', 'NTB', 'NTT', 'NAD']);
    let debounceTimer = null;
    let abortController = null;
    let selectedLabel = '';
    let currentResults = [];
    let activeIndex = -1;

    function formatWilayah(text) {
        if (!text) return '';
        return String(text)
            .trim()
            .toLowerCase()
            .split(/\s+/)
            .map((word) => {
                const upper = word.toUpperCase();
                return keepUpper.has(upper) ? upper : word.charAt(0).toUpperCase() + word.slice(1);
            })
            .join(' ');
    }

    function setStatus(message, tone = 'normal') {
        statusEl.textContent = message;
        const toneClass = {
            normal: 'text-badan',
            success: 'text-emerald-950',
            error: 'text-red-800',
        }[tone] || 'text-badan';
        statusEl.className = `mt-1.5 text-xs ${toneClass}`;
    }

    function closeDropdown() {
        suggestionsBox.classList.add('hidden');
        searchInput.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    }

    function openDropdown() {
        suggestionsBox.classList.remove('hidden');
        searchInput.setAttribute('aria-expanded', 'true');
    }

    function updateActiveOption() {
        const buttons = suggestionsBox.querySelectorAll('button[role="option"]');
        buttons.forEach((btn, idx) => {
            const isActive = idx === activeIndex;
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            btn.classList.toggle('bg-shibori-muda', isActive);
        });
        if (activeIndex >= 0 && buttons[activeIndex]) {
            buttons[activeIndex].scrollIntoView({ block: 'nearest' });
        }
    }

    function selectDestination(item) {
        const label = item.label || [item.subdistrict_name, item.district_name, item.city_name, item.province_name, item.zip_code].filter(Boolean).join(', ');
        hiddenIdInput.value = String(item.id);
        selectedLabel = label;
        searchInput.value = label;

        fieldProvinsi.value = formatWilayah(item.province_name);
        fieldKota.value = formatWilayah(item.city_name);
        fieldKecamatan.value = formatWilayah(item.district_name);
        fieldKelurahan.value = formatWilayah(item.subdistrict_name);
        fieldKodePos.value = String(item.zip_code ?? '').trim();

        closeDropdown();
        setStatus(`Wilayah terpilih: ${label} (ID #${item.id})`, 'success');
    }

    function renderSuggestions(items) {
        currentResults = Array.isArray(items) ? items : [];
        activeIndex = -1;
        suggestionsBox.textContent = '';

        if (currentResults.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-3 py-2.5 text-xs text-badan';
            empty.textContent = 'Wilayah tidak ditemukan. Coba nama kelurahan lain atau 5 digit kode pos.';
            suggestionsBox.appendChild(empty);
            openDropdown();
            setStatus('Wilayah tidak ditemukan. Coba kata kunci lain.', 'error');
            return;
        }

        currentResults.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', 'false');
            btn.className = 'block w-full border-b border-garis px-3 py-2.5 text-left text-xs text-tinta last:border-b-0 hover:bg-shibori-muda focus:bg-shibori-muda focus:outline-none';
            btn.textContent = item.label || `${item.subdistrict_name}, ${item.district_name}, ${item.city_name} ${item.zip_code}`;
            btn.addEventListener('click', () => selectDestination(item));
            suggestionsBox.appendChild(btn);
        });

        openDropdown();
        setStatus(`Ditemukan ${currentResults.length} wilayah. Klik salah satu pilihan di daftar.`);
    }

    async function fetchDestinations(query) {
        const key = query.toLowerCase();
        if (cache.has(key)) {
            renderSuggestions(cache.get(key));
            return;
        }

        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        setStatus('Mencari wilayah di RajaOngkir...');

        try {
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('q', query);
            url.searchParams.set('limit', '10');

            const response = await fetch(url.toString(), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: abortController.signal,
            });

            if (response.status === 429) {
                closeDropdown();
                setStatus('Terlalu banyak pencarian. Tunggu beberapa detik lalu coba lagi.', 'error');
                return;
            }

            if (response.status === 401) {
                closeDropdown();
                setStatus('Sesi login kamu habis. Silakan muat ulang halaman dan login kembali.', 'error');
                return;
            }

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                closeDropdown();
                setStatus(payload.message || 'Gagal memuat saran wilayah saat ini.', 'error');
                return;
            }

            const list = Array.isArray(payload.data) ? payload.data : [];
            cache.set(key, list);
            renderSuggestions(list);
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            closeDropdown();
            setStatus('Koneksi ke layanan wilayah gagal. Silakan coba lagi.', 'error');
        }
    }

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim();

        if (hiddenIdInput.value && query !== '' && query !== selectedLabel) {
            hiddenIdInput.value = '';
            fieldProvinsi.value = '';
            fieldKota.value = '';
            fieldKecamatan.value = '';
            fieldKelurahan.value = '';
            fieldKodePos.value = '';
        }

        clearTimeout(debounceTimer);

        if (query.length < 3) {
            if (abortController) abortController.abort();
            closeDropdown();
            setStatus(
                hiddenIdInput.value
                    ? `Wilayah terhubung ke RajaOngkir (ID #${hiddenIdInput.value}). Ketik minimal 3 huruf jika ingin mengganti.`
                    : 'Ketik minimal 3 huruf nama kelurahan atau 5 digit kode pos, lalu pilih dari daftar saran.',
                hiddenIdInput.value ? 'success' : 'normal'
            );
            return;
        }

        if (query === selectedLabel && hiddenIdInput.value) {
            return;
        }

        debounceTimer = setTimeout(() => fetchDestinations(query), 400);
    });

    searchInput.addEventListener('keydown', (event) => {
        if (suggestionsBox.classList.contains('hidden')) return;

        if (event.key === 'ArrowDown' && currentResults.length > 0) {
            event.preventDefault();
            activeIndex = (activeIndex + 1) % currentResults.length;
            updateActiveOption();
        } else if (event.key === 'ArrowUp' && currentResults.length > 0) {
            event.preventDefault();
            activeIndex = (activeIndex - 1 + currentResults.length) % currentResults.length;
            updateActiveOption();
        } else if (event.key === 'Enter' && currentResults.length > 0) {
            event.preventDefault();
            if (activeIndex >= 0 && currentResults[activeIndex]) {
                selectDestination(currentResults[activeIndex]);
            }
        } else if (event.key === 'Escape') {
            closeDropdown();
        }
    });

    document.addEventListener('click', (event) => {
        if (!suggestionsBox.contains(event.target) && event.target !== searchInput) {
            closeDropdown();
        }
    });

    form.addEventListener('submit', (event) => {
        if (!hiddenIdInput.value.trim()) {
            event.preventDefault();
            setStatus('Pilih kelurahan atau kode pos dari daftar saran RajaOngkir terlebih dahulu.', 'error');
            searchInput.focus();
        }
    });
});
</script>
@endpush
