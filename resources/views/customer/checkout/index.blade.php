@extends('layouts.app')

@section('title', 'Checkout Pre-Order | KamaKu')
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
    <div class="border-b border-garis pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('customer.cart.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Keranjang</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-tinta">Checkout</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Checkout Pre-Order</h1>
        <p class="mt-1 text-sm text-badan">Pilih metode pengambilan barang dan lengkapi detail pengiriman sebelum pembayaran.</p>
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
                <section aria-labelledby="metode-heading" class="border border-garis bg-white p-4 sm:p-6">
                    <h2 id="metode-heading" class="font-serif text-xl font-semibold text-tinta">1. Metode Pemenuhan Pesanan</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                    <fieldset class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                        <legend class="sr-only">Pilih metode pemenuhan pesanan</legend>

                        <label class="flex cursor-pointer items-start gap-3 border border-garis p-4 has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori">
                            <input type="radio" name="metode_pemenuhan" value="ekspedisi" class="mt-1 h-4 w-4 accent-shibori" {{ old('metode_pemenuhan', 'ekspedisi') === 'ekspedisi' ? 'checked' : '' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Kirim via Ekspedisi</strong>
                                <span class="mt-0.5 block text-xs text-badan">Dikirim ke alamat rumah/kantor setelah masa produksi PO selesai.</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 border border-garis p-4 has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori">
                            <input type="radio" name="metode_pemenuhan" value="ots_event" class="mt-1 h-4 w-4 accent-shibori" {{ old('metode_pemenuhan') === 'ots_event' ? 'checked' : '' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Ambil di Booth OTS Event</strong>
                                <span class="mt-0.5 block text-xs text-badan">Bebas ongkos kirim. Ambil langsung di booth KamaKu saat event berlangsung.</span>
                            </span>
                        </label>
                    </fieldset>
                </section>

                {{-- 2A. Panel Alamat Pengiriman (Ekspedisi) --}}
                <section id="panel-ekspedisi" aria-labelledby="alamat-heading" class="border border-garis bg-white p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="alamat-heading" class="font-serif text-xl font-semibold text-tinta">2. Alamat Pengiriman & Kurir</h2>
                            <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>
                        </div>
                        <a href="{{ route('customer.addresses.index', ['from' => 'checkout']) }}"
                           class="inline-flex min-h-11 items-center border border-shibori px-4 text-sm font-medium text-shibori hover:bg-shibori-muda">
                            + Tambah Alamat Baru
                        </a>
                    </div>

                    @if ($addresses->isEmpty())
                        <div class="mt-4 border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
                            <p>Kamu belum memiliki alamat tersimpan. Klik tombol <strong>+ Tambah Alamat Baru</strong> untuk menambahkan alamat pengiriman.</p>
                        </div>
                    @else
                        <fieldset class="mt-5 min-w-0 space-y-3">
                            <legend class="sr-only">Pilih alamat pengiriman</legend>
                            @foreach ($addresses as $addr)
                                <div class="flex flex-col gap-3 border border-garis p-4 has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori sm:flex-row sm:items-start sm:justify-between">
                                    <label class="flex flex-1 cursor-pointer items-start gap-3">
                                        <input
                                            type="radio"
                                            name="user_address_id"
                                            value="{{ $addr->id }}"
                                            class="mt-1 h-4 w-4 accent-shibori"
                                            {{ (string) old('user_address_id', $defaultAddress?->id) === (string) $addr->id ? 'checked' : '' }}
                                        >
                                        <span class="text-sm">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <strong class="font-medium text-tinta">{{ $addr->label_alamat }}</strong>
                                                <span class="text-badan">&middot; {{ $addr->nama_penerima }} ({{ $addr->no_telepon }})</span>
                                                @if ($addr->is_default)
                                                    <span class="border border-shibori bg-white px-1.5 py-0.5 text-[11px] font-medium text-shibori">Utama</span>
                                                @endif
                                            </span>
                                            <span class="mt-1 block text-xs leading-relaxed text-badan">
                                                {{ $addr->alamat_rincian }}, Kel. {{ $addr->kelurahan_desa }}, Kec. {{ $addr->kecamatan }}, {{ $addr->kota_kabupaten }}, {{ $addr->provinsi }} {{ $addr->kode_pos }}
                                            </span>
                                        </span>
                                    </label>

                                    <a href="{{ route('customer.addresses.index', ['edit' => $addr->id, 'from' => 'checkout']) }}#form-alamat"
                                       class="inline-flex min-h-11 shrink-0 items-center justify-center border border-garis bg-white px-4 text-xs font-medium text-tinta hover:bg-shibori-muda">
                                        Edit
                                    </a>
                                </div>
                            @endforeach
                        </fieldset>
                    @endif

                    <div class="mt-5">
                        <label for="kurir" class="block text-sm font-medium text-tinta">Pilihan Kurir</label>
                        <select id="kurir" name="kurir" class="mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori sm:max-w-xs">
                            <option value="JNE Reguler" {{ old('kurir') === 'JNE Reguler' ? 'selected' : '' }}>JNE Reguler (Rp 15.000)</option>
                            <option value="J&T Express" {{ old('kurir') === 'J&T Express' ? 'selected' : '' }}>J&amp;T Express (Rp 15.000)</option>
                            <option value="SiCepat REG" {{ old('kurir') === 'SiCepat REG' ? 'selected' : '' }}>SiCepat REG (Rp 15.000)</option>
                        </select>
                    </div>
                </section>

                {{-- 2B. Panel Info Booth OTS Event --}}
                <section id="panel-ots" aria-labelledby="ots-heading" class="hidden border border-garis bg-white p-4 sm:p-6">
                    <h2 id="ots-heading" class="font-serif text-xl font-semibold text-tinta">2. Informasi Pengambilan Booth OTS</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                    <div class="mt-4 space-y-2 border border-garis bg-shibori-muda p-4 text-sm text-tinta">
                        @if ($activeEvent)
                            <p><strong class="text-tinta">Event:</strong> {{ $activeEvent->nama_event }}</p>
                            <p><strong class="text-tinta">Lokasi Booth:</strong> {{ $activeEvent->lokasi_booth ?? 'Booth Official KamaKu' }}</p>
                            <p><strong class="text-tinta">Periode Event:</strong> {{ $activeEvent->tanggal_mulai }} s/d {{ $activeEvent->tanggal_selesai }}</p>
                        @else
                            <p class="font-medium text-tinta">Pengambilan Langsung di Booth Official KamaKu</p>
                            <p class="text-xs text-badan">Tunjukkan kode pesanan (invoice) dan identitas pemesan kepada petugas booth saat pengambilan berlangsung. Biaya ongkos kirim Rp 0.</p>
                        @endif
                    </div>
                </section>
            </form>
        </div>

        {{-- Ringkasan Order & Tombol Bayar --}}
        <aside aria-labelledby="ringkasan-checkout" class="h-fit border border-garis bg-white p-4 sm:p-6 lg:sticky lg:top-6">
            <h2 id="ringkasan-checkout" class="font-serif text-xl font-semibold text-tinta">Ringkasan Pesanan</h2>
            <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

            <ul class="mt-5 divide-y divide-garis border-b border-garis pb-4 text-sm">
                @forelse ($items as $item)
                    @php
                        $nama = $item['nama_produk'] ?? $item['name'] ?? 'Produk Batik';
                        $warna = $item['warna'] ?? '-';
                        $ukuran = $item['ukuran'] ?? '-';
                        $qty = (int) ($item['qty'] ?? 1);
                        $harga = (float) ($item['harga_satuan'] ?? $item['price'] ?? 0);
                    @endphp
                    <li class="py-3 first:pt-0">
                        <div class="flex justify-between gap-3">
                            <span class="font-medium text-tinta">{{ $nama }} <span class="whitespace-nowrap text-badan">&times; {{ $qty }}</span></span>
                            <span class="shrink-0 tabular-nums text-tinta">Rp {{ number_format($harga * $qty, 0, ',', '.') }}</span>
                        </div>
                        <p class="mt-0.5 text-xs text-badan">{{ $warna }} / {{ $ukuran }}</p>
                    </li>
                @empty
                    <li class="py-2 text-xs text-badan">Tidak ada item di keranjang.</li>
                @endforelse
            </ul>

            <dl class="mt-4 space-y-2.5 border-b border-garis pb-4 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-badan">Subtotal Produk</dt>
                    <dd id="summary-subtotal" data-value="{{ $subtotal }}" class="font-medium tabular-nums text-tinta">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-badan">Ongkos Kirim</dt>
                    <dd id="summary-ongkir" data-default="{{ $defaultOngkir }}" class="font-medium tabular-nums text-tinta">Rp {{ number_format($defaultOngkir, 0, ',', '.') }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex items-baseline justify-between gap-3 border border-garis bg-shibori-muda px-4 py-3">
                <span class="text-sm font-medium text-tinta">Total Bayar</span>
                <span id="summary-total" class="font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format($subtotal + $defaultOngkir, 0, ',', '.') }}</span>
            </div>

            <button type="submit" form="checkout-form" class="mt-6 flex min-h-11 w-full items-center justify-center bg-shibori px-5 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                Buat Pesanan &amp; Lanjut Bayar
            </button>
            <p class="mt-3 text-xs leading-relaxed text-badan">
                Batas waktu pembayaran adalah <strong>1 jam</strong> setelah pesanan dibuat melalui Midtrans Snap.
            </p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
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
