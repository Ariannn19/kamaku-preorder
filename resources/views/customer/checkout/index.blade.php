@extends('layouts.app')

@section('title', 'Checkout Pre-Order — KamaKu')
@section('description', 'Pilih metode pemenuhan pesanan, alamat pengiriman, dan selesaikan pembayaran pre-order KamaKu.')

@section('content')
@php
    $items = collect($cartItems ?? session('cart', []));
    $addresses = collect($userAddresses ?? auth()->user()?->addresses ?? []);
    $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
    $subtotal = $items->sum(fn ($item) => ((float) ($item['harga_satuan'] ?? $item['price'] ?? 0)) * ((int) ($item['qty'] ?? 1)));
    $defaultOngkir = (float) ($ongkosKirim ?? 15000);
    $activeEvent = $event ?? null;
@endphp

<div class="space-y-8">
    <div class="border-b border-stone-200 pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-stone-600">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('customer.cart.index') }}" class="hover:text-tinta hover:underline">Keranjang</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-tinta">Checkout</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Checkout Pre-Order</h1>
        <p class="mt-1 text-sm text-stone-700">Pilih metode pengambilan barang dan lengkapi detail pengiriman sebelum pembayaran.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            <p class="font-medium">Periksa kembali data checkout kamu:</p>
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

    <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr]">
        <div class="space-y-8">
            {{-- Form Utama Checkout --}}
            <form id="checkout-form" method="POST" action="{{ Route::has('customer.checkout.store') ? route('customer.checkout.store') : '#' }}" class="space-y-6">
                @csrf

                {{-- 1. Metode Pemenuhan --}}
                <section aria-labelledby="metode-heading" class="border border-stone-200 bg-white p-6">
                    <h2 id="metode-heading" class="font-serif text-xl font-semibold text-tinta">1. Metode Pemenuhan Pesanan</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 border border-stone-300 p-4 has-[:checked]:border-sogan has-[:checked]:bg-kertas">
                            <input type="radio" name="metode_pemenuhan" value="ekspedisi" class="mt-1 accent-sogan" {{ old('metode_pemenuhan', 'ekspedisi') === 'ekspedisi' ? 'checked' : '' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Kirim via Ekspedisi</strong>
                                <span class="mt-0.5 block text-xs text-stone-600">Dikirim ke alamat rumah/kantor setelah masa produksi PO selesai.</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 border border-stone-300 p-4 has-[:checked]:border-sogan has-[:checked]:bg-kertas">
                            <input type="radio" name="metode_pemenuhan" value="ots_event" class="mt-1 accent-sogan" {{ old('metode_pemenuhan') === 'ots_event' ? 'checked' : '' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Ambil di Booth OTS Event</strong>
                                <span class="mt-0.5 block text-xs text-stone-600">Bebas ongkos kirim. Ambil langsung di booth KamaKu saat event berlangsung.</span>
                            </span>
                        </label>
                    </div>
                </section>

                {{-- 2A. Panel Alamat Pengiriman (Ekspedisi) --}}
                <section id="panel-ekspedisi" aria-labelledby="alamat-heading" class="border border-stone-200 bg-white p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 id="alamat-heading" class="font-serif text-xl font-semibold text-tinta">2. Alamat Pengiriman & Kurir</h2>
                            <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>
                        </div>
                        <a href="#form-tambah-alamat" class="inline-flex min-h-10 items-center border border-stone-300 px-3 text-xs font-medium text-tinta hover:bg-stone-100">
                            + Tambah Alamat Baru
                        </a>
                    </div>

                    @if ($addresses->isEmpty())
                        <p class="mt-4 border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                            Kamu belum memiliki alamat tersimpan. Silakan isi form <strong>Tambah Alamat Baru</strong> di bagian bawah halaman ini terlebih dahulu.
                        </p>
                    @else
                        <div class="mt-5 space-y-3">
                            @foreach ($addresses as $addr)
                                <label class="flex cursor-pointer items-start gap-3 border border-stone-300 p-4 has-[:checked]:border-sogan has-[:checked]:bg-kertas">
                                    <input
                                        type="radio"
                                        name="user_address_id"
                                        value="{{ $addr->id }}"
                                        class="mt-1 accent-sogan"
                                        {{ (string) old('user_address_id', $defaultAddress?->id) === (string) $addr->id ? 'checked' : '' }}
                                    >
                                    <span class="text-sm">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <strong class="font-medium text-tinta">{{ $addr->label_alamat }}</strong>
                                            <span class="text-stone-700">&mdash; {{ $addr->nama_penerima }} ({{ $addr->no_telepon }})</span>
                                            @if ($addr->is_default)
                                                <span class="border border-sogan px-1.5 py-0.5 text-[11px] font-medium text-sogan">Utama</span>
                                            @endif
                                        </span>
                                        <span class="mt-1 block text-xs leading-relaxed text-stone-700">
                                            {{ $addr->alamat_rincian }}, Kel. {{ $addr->kelurahan_desa }}, Kec. {{ $addr->kecamatan }}, {{ $addr->kota_kabupaten }}, {{ $addr->provinsi }} {{ $addr->kode_pos }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-5">
                        <label for="kurir" class="block text-sm font-medium text-tinta">Pilihan Kurir</label>
                        <select id="kurir" name="kurir" class="mt-1.5 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none sm:max-w-xs">
                            <option value="JNE Reguler" {{ old('kurir') === 'JNE Reguler' ? 'selected' : '' }}>JNE Reguler (Rp 15.000)</option>
                            <option value="J&T Express" {{ old('kurir') === 'J&T Express' ? 'selected' : '' }}>J&amp;T Express (Rp 15.000)</option>
                            <option value="SiCepat REG" {{ old('kurir') === 'SiCepat REG' ? 'selected' : '' }}>SiCepat REG (Rp 15.000)</option>
                        </select>
                    </div>
                </section>

                {{-- 2B. Panel Info Booth OTS Event --}}
                <section id="panel-ots" aria-labelledby="ots-heading" class="hidden border border-stone-200 bg-white p-6">
                    <h2 id="ots-heading" class="font-serif text-xl font-semibold text-tinta">2. Informasi Pengambilan Booth OTS</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>

                    <div class="mt-4 space-y-2 border border-stone-200 bg-kertas p-4 text-sm text-stone-800">
                        @if ($activeEvent)
                            <p><strong class="text-tinta">Event:</strong> {{ $activeEvent->nama_event }}</p>
                            <p><strong class="text-tinta">Lokasi Booth:</strong> {{ $activeEvent->lokasi_booth ?? 'Booth Official KamaKu' }}</p>
                            <p><strong class="text-tinta">Periode Event:</strong> {{ $activeEvent->tanggal_mulai }} s/d {{ $activeEvent->tanggal_selesai }}</p>
                        @else
                            <p class="font-medium text-tinta">Pengambilan Langsung di Booth Official KamaKu</p>
                            <p class="text-xs text-stone-700">Tunjukkan kode pesanan (invoice) dan identitas pemesan kepada petugas booth saat pengambilan berlangsung. Biaya ongkos kirim Rp 0.</p>
                        @endif
                    </div>
                </section>
            </form>

            {{-- Form Tambah Alamat Baru + Native Fetch Kode Pos (FR-08 / AC-13) --}}
            <section id="form-tambah-alamat" aria-labelledby="tambah-alamat-heading" class="border border-stone-200 bg-white p-6">
                <h2 id="tambah-alamat-heading" class="font-serif text-xl font-semibold text-tinta">Tambah Alamat Pengiriman Baru</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>
                <p class="mt-2 text-xs text-stone-600">Ketik nama kelurahan/desa untuk mengisi kecamatan, kota/kabupaten, provinsi, dan kode pos secara otomatis.</p>

                <form method="POST" action="{{ Route::has('customer.addresses.store') ? route('customer.addresses.store') : '#' }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @csrf

                    <div>
                        <label for="label_alamat" class="block text-sm font-medium text-tinta">Label Alamat <span class="text-red-700">*</span></label>
                        <input id="label_alamat" name="label_alamat" type="text" required placeholder="Rumah / Kantor / Kos" value="{{ old('label_alamat') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div>
                        <label for="nama_penerima" class="block text-sm font-medium text-tinta">Nama Penerima <span class="text-red-700">*</span></label>
                        <input id="nama_penerima" name="nama_penerima" type="text" required value="{{ old('nama_penerima', auth()->user()?->name) }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div>
                        <label for="no_telepon" class="block text-sm font-medium text-tinta">Nomor Telepon / WhatsApp <span class="text-red-700">*</span></label>
                        <input id="no_telepon" name="no_telepon" type="tel" required placeholder="08xxxxxxxxxx" value="{{ old('no_telepon') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div class="relative">
                        <label for="kelurahan_desa" class="block text-sm font-medium text-tinta">Kelurahan / Desa <span class="text-red-700">*</span></label>
                        <input
                            id="kelurahan_desa"
                            name="kelurahan_desa"
                            type="text"
                            required
                            autocomplete="off"
                            data-endpoint="{{ route('api.postal-code') }}"
                            placeholder="Contoh: Cihapit / Dago / Menteng"
                            value="{{ old('kelurahan_desa') }}"
                            class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none"
                        >
                        <div id="postal-code-suggestions" class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-56 overflow-y-auto border border-stone-300 bg-white shadow-sm"></div>
                        <p id="postal-code-status" class="mt-1.5 text-xs text-stone-600">Ketik minimal 3 huruf kelurahan/desa untuk mengisi kode pos otomatis.</p>
                    </div>

                    <div>
                        <label for="kecamatan" class="block text-sm font-medium text-tinta">Kecamatan <span class="text-red-700">*</span></label>
                        <input id="kecamatan" name="kecamatan" type="text" required value="{{ old('kecamatan') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div>
                        <label for="kota_kabupaten" class="block text-sm font-medium text-tinta">Kota / Kabupaten <span class="text-red-700">*</span></label>
                        <input id="kota_kabupaten" name="kota_kabupaten" type="text" required value="{{ old('kota_kabupaten') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div>
                        <label for="provinsi" class="block text-sm font-medium text-tinta">Provinsi <span class="text-red-700">*</span></label>
                        <input id="provinsi" name="provinsi" type="text" required value="{{ old('provinsi') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div>
                        <label for="kode_pos" class="block text-sm font-medium text-tinta">Kode Pos <span class="text-red-700">*</span></label>
                        <input id="kode_pos" name="kode_pos" type="text" required maxlength="10" placeholder="40114" value="{{ old('kode_pos') }}" class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 font-mono text-sm text-tinta focus:border-sogan focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat_rincian" class="block text-sm font-medium text-tinta">Alamat Rincian (Jalan, Nomor Rumah, RT/RW, Patokan) <span class="text-red-700">*</span></label>
                        <textarea id="alamat_rincian" name="alamat_rincian" rows="3" required placeholder="Jl. Riau No. 114, RT 02/RW 05" class="mt-1 w-full border border-stone-300 bg-white p-3 text-sm text-tinta focus:border-sogan focus:outline-none">{{ old('alamat_rincian') }}</textarea>
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2">
                        <input id="is_default" name="is_default" type="checkbox" value="1" class="h-4 w-4 accent-sogan" {{ old('is_default') ? 'checked' : '' }}>
                        <label for="is_default" class="text-sm text-stone-700">Jadikan alamat utama pengiriman</label>
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center border border-sogan bg-white px-5 text-sm font-medium text-sogan hover:bg-sogan hover:text-white">
                            Simpan Alamat Baru
                        </button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Ringkasan Order & Tombol Bayar --}}
        <aside aria-labelledby="ringkasan-checkout" class="h-fit border border-stone-200 bg-white p-6">
            <h2 id="ringkasan-checkout" class="font-serif text-xl font-semibold text-tinta">Ringkasan Pesanan</h2>
            <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>

            <ul class="mt-5 divide-y divide-stone-200 border-b border-stone-200 pb-4 text-sm">
                @forelse ($items as $item)
                    @php
                        $nama = $item['nama_produk'] ?? $item['name'] ?? 'Produk Batik';
                        $warna = $item['warna'] ?? '-';
                        $ukuran = $item['ukuran'] ?? '-';
                        $qty = (int) ($item['qty'] ?? 1);
                        $harga = (float) ($item['harga_satuan'] ?? $item['price'] ?? 0);
                    @endphp
                    <li class="py-2.5 first:pt-0">
                        <div class="flex justify-between gap-2">
                            <span class="font-medium text-tinta">{{ $nama }} <span class="text-stone-600">&times; {{ $qty }}</span></span>
                            <span class="shrink-0 text-tinta">Rp {{ number_format($harga * $qty, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-xs text-stone-600">{{ $warna }} / {{ $ukuran }}</p>
                    </li>
                @empty
                    <li class="py-2 text-xs text-stone-600">Tidak ada item di keranjang.</li>
                @endforelse
            </ul>

            <dl class="mt-4 space-y-2.5 border-b border-stone-200 pb-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-stone-600">Subtotal Produk</dt>
                    <dd id="summary-subtotal" data-value="{{ $subtotal }}" class="font-medium text-tinta">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-stone-600">Ongkos Kirim</dt>
                    <dd id="summary-ongkir" data-default="{{ $defaultOngkir }}" class="font-medium text-tinta">Rp {{ number_format($defaultOngkir, 0, ',', '.') }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-sm font-medium text-tinta">Total Bayar</span>
                <span id="summary-total" class="font-serif text-2xl font-semibold text-tinta">Rp {{ number_format($subtotal + $defaultOngkir, 0, ',', '.') }}</span>
            </div>

            <button type="submit" form="checkout-form" class="mt-6 flex min-h-11 w-full items-center justify-center bg-sogan px-5 text-sm font-medium text-white hover:opacity-95">
                Buat Pesanan &amp; Lanjut Bayar
            </button>
            <p class="mt-3 text-xs leading-relaxed text-stone-600">
                Batas waktu pembayaran adalah <strong>1 jam</strong> setelah pesanan dibuat melalui Midtrans Snap.
            </p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/postal-code.js') }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const radios = document.querySelectorAll('input[name="metode_pemenuhan"]');
    const panelEkspedisi = document.getElementById('panel-ekspedisi');
    const panelOts = document.getElementById('panel-ots');
    const subtotalEl = document.getElementById('summary-subtotal');
    const ongkirEl = document.getElementById('summary-ongkir');
    const totalEl = document.getElementById('summary-total');

    const formatRupiah = (angka) => 'Rp ' + Number(angka).toLocaleString('id-ID');

    const syncMetode = () => {
        const selected = document.querySelector('input[name="metode_pemenuhan"]:checked')?.value || 'ekspedisi';
        const subtotal = Number(subtotalEl?.dataset.value || 0);
        const defaultOngkir = Number(ongkirEl?.dataset.default || 15000);

        if (selected === 'ots_event') {
            panelEkspedisi?.classList.add('hidden');
            panelOts?.classList.remove('hidden');
            if (ongkirEl) ongkirEl.textContent = formatRupiah(0);
            if (totalEl) totalEl.textContent = formatRupiah(subtotal);
        } else {
            panelEkspedisi?.classList.remove('hidden');
            panelOts?.classList.add('hidden');
            if (ongkirEl) ongkirEl.textContent = formatRupiah(defaultOngkir);
            if (totalEl) totalEl.textContent = formatRupiah(subtotal + defaultOngkir);
        }
    };

    radios.forEach((radio) => radio.addEventListener('change', syncMetode));
    syncMetode();
});
</script>
@endpush