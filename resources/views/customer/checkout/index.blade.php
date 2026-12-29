@extends('layouts.app')

@section('title', 'Checkout Pre-Order | KamaKu')
@section('description', 'Pilih metode pemenuhan pesanan, alamat pengiriman, metode pembayaran, dan selesaikan pre-order KamaKu.')

@section('content')
@php
    $items = collect($cartItems ?? session('cart', []));
    $addresses = collect($userAddresses ?? auth()->user()?->addresses ?? []);
    $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
    $subtotal = (int) ($subtotal ?? $items->sum(fn ($item) => ((int) ($item['harga_satuan'] ?? $item['price'] ?? 0)) * ((int) ($item['qty'] ?? 1))));
    $beratTotal = (int) ($totalBeratGram ?? $items->sum(fn ($item) => ((int) ($item['berat_gram'] ?? 0)) * ((int) ($item['qty'] ?? 1))));
    $activeEvent = $event ?? null;
    $hasMultipleEvents = (bool) ($hasMultipleEvents ?? false);
    $hasMixedEventAndGeneral = (bool) ($hasMixedEventAndGeneral ?? false);
    $hasMixedCart = (bool) ($hasMixedCart ?? ($hasMultipleEvents || $hasMixedEventAndGeneral));
    $canUseOts = (bool) ($canUseOts ?? ! $hasMixedCart);
    $isGeneralOnly = (bool) ($isGeneralOnly ?? (! $canUseOts && ! $hasMixedCart));
    $eventNames = collect($eventNames ?? []);
    $initialMetode = $canUseOts ? old('metode_pemenuhan', 'ekspedisi') : 'ekspedisi';
    $selectedAddressId = (string) old('user_address_id', $defaultAddress?->id);

    $rawPaymentMethods = $paymentMethods ?? \App\Services\MidtransService::getPaymentMethods(true);
    $paymentMethodsList = collect($rawPaymentMethods)
        ->filter(fn ($cfg) => is_array($cfg) && ($cfg['active'] ?? true) === true)
        ->map(fn ($cfg, $key) => [
            'key' => (string) $key,
            'label' => (string) ($cfg['label'] ?? $key),
            'group' => (string) ($cfg['group'] ?? 'Lainnya'),
            'fee_flat' => max(0, (int) ($cfg['fee_flat'] ?? 0)),
            'fee_percent' => max(0.0, (float) ($cfg['fee_percent'] ?? 0)),
        ]);
    $groupedPaymentMethods = $paymentMethodsList->groupBy('group');
    $oldPaymentMethod = (string) old('metode_pembayaran', '');
    $selectedPaymentMethod = $paymentMethodsList->has($oldPaymentMethod) ? $oldPaymentMethod : '';

    $formatFeeBadge = static function (int $flat, float $percent): string {
        $parts = [];
        if ($flat > 0) {
            $parts[] = 'Rp '.number_format($flat, 0, ',', '.');
        }
        if ($percent > 0) {
            $formattedPct = rtrim(rtrim(number_format($percent, 2, ',', ''), '0'), ',');
            $parts[] = $formattedPct.'%';
        }

        return empty($parts) ? 'Gratis' : implode(' + ', $parts);
    };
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
        <p class="mt-1 text-sm text-badan">Pilih metode pengambilan barang, tentukan layanan kurir, lalu pilih metode pembayaran untuk meninjau biaya layanan.</p>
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

    @if ($hasMixedCart)
        <div role="alert" class="border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <p class="font-semibold">Perhatian: Isi keranjang mencampur kategori katalog</p>
            <p class="mt-1 text-xs leading-relaxed">
                @if ($hasMultipleEvents && $hasMixedEventAndGeneral)
                    Keranjang kamu berisi produk dari beberapa event ({{ $eventNames->join(', ') }}) sekaligus produk Katalog General.
                @elseif ($hasMultipleEvents)
                    Keranjang kamu berisi produk dari lebih dari satu event ({{ $eventNames->join(', ') }}).
                @else
                    Keranjang kamu mencampur produk PO Event ({{ $eventNames->first() }}) dan produk Katalog General.
                @endif
                Metode <strong>Ambil di Booth OTS Event</strong> dinonaktifkan sementara — silakan lanjutkan via pengiriman Ekspedisi, atau kembali ke keranjang untuk memisahkan pesanan.
            </p>
        </div>
    @elseif ($isGeneralOnly)
        <div role="alert" class="border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <p class="font-semibold">Perhatian: Ambil di Booth OTS tidak tersedia untuk Katalog General</p>
            <p class="mt-1 text-xs leading-relaxed">
                Keranjang kamu berisi produk Katalog General (non-event), sehingga metode <strong>Ambil di Booth OTS Event</strong> dinonaktifkan. Silakan lanjutkan pesanan melalui pengiriman Ekspedisi.
            </p>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr]">
        <div class="space-y-8">
            {{-- Form Utama Checkout --}}
            <form id="checkout-form" method="POST" action="{{ Route::has('customer.checkout.store') ? route('customer.checkout.store') : '#' }}" class="space-y-6">
                @csrf

                {{-- Nilai kurir & layanan hasil pilihan real-time RajaOngkir --}}
                <input type="hidden" id="kurir" name="kurir" value="{{ old('kurir') }}">
                <input type="hidden" id="layanan_kurir" name="layanan_kurir" value="{{ old('layanan_kurir') }}">

                {{-- 1. Metode Pemenuhan --}}
                <section aria-labelledby="metode-heading" class="border border-garis bg-white p-4 sm:p-6">
                    <h2 id="metode-heading" class="font-serif text-xl font-semibold text-tinta">1. Metode Pemenuhan Pesanan</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                    <fieldset class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                        <legend class="sr-only">Pilih metode pemenuhan pesanan</legend>

                        <label class="flex cursor-pointer items-start gap-3 border border-garis p-4 has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori">
                            <input type="radio" name="metode_pemenuhan" value="ekspedisi" class="mt-1 h-4 w-4 accent-shibori" {{ $initialMetode === 'ekspedisi' ? 'checked' : '' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Kirim via Ekspedisi</strong>
                                <span class="mt-0.5 block text-xs text-badan">Dikirim ke alamat rumah/kantor setelah masa produksi PO selesai.</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 border border-garis p-4 {{ $canUseOts ? 'cursor-pointer has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori' : 'cursor-not-allowed bg-slate-100 opacity-70' }}">
                            <input type="radio" name="metode_pemenuhan" value="ots_event" class="mt-1 h-4 w-4 accent-shibori" {{ $initialMetode === 'ots_event' ? 'checked' : '' }} {{ $canUseOts ? '' : 'disabled' }}>
                            <span class="text-sm">
                                <strong class="block font-medium text-tinta">Ambil di Booth OTS Event</strong>
                                <span class="mt-0.5 block text-xs text-badan">
                                    @if ($canUseOts)
                                        Bebas ongkos kirim. Ambil langsung di booth KamaKu saat event berlangsung.
                                    @elseif ($hasMixedCart)
                                        Tidak tersedia karena isi keranjang mencampur beda event / Event + General.
                                    @else
                                        Tidak tersedia untuk produk Katalog General (non-event). Silakan gunakan pengiriman Ekspedisi.
                                    @endif
                                </span>
                            </span>
                        </label>
                    </fieldset>
                </section>

                {{-- 2A. Panel Alamat Pengiriman & Pilihan Kurir Real-Time (Ekspedisi) --}}
                <section id="panel-ekspedisi"
                         aria-labelledby="alamat-heading"
                         class="{{ $initialMetode === 'ots_event' ? 'hidden ' : '' }}border border-garis bg-white p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="alamat-heading" class="font-serif text-xl font-semibold text-tinta">2. Alamat Pengiriman &amp; Kurir</h2>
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
                                            data-destination-id="{{ $addr->rajaongkir_destination_id ?? '' }}"
                                            class="mt-1 h-4 w-4 accent-shibori"
                                            {{ $selectedAddressId === (string) $addr->id ? 'checked' : '' }}
                                        >
                                        <span class="text-sm">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <strong class="font-medium text-tinta">{{ $addr->label_alamat }}</strong>
                                                <span class="text-badan">&middot; {{ $addr->nama_penerima }} ({{ $addr->no_telepon }})</span>
                                                @if ($addr->is_default)
                                                    <span class="border border-shibori bg-white px-1.5 py-0.5 text-[11px] font-medium text-shibori">Utama</span>
                                                @endif
                                                @if (! $addr->rajaongkir_destination_id)
                                                    <span class="border border-red-800 bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-950">Belum terhubung RajaOngkir</span>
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

                    @error('user_address_id')
                        <p class="mt-2 text-xs font-medium text-red-800">{{ $message }}</p>
                    @enderror

                    {{-- Pilihan Layanan Kurir Real-Time --}}
                    <div id="shipping-section"
                         class="mt-6 border-t border-garis pt-5"
                         data-cost-endpoint="{{ route('api.shipping.cost') }}"
                         data-weight="{{ $beratTotal }}"
                         data-old-kurir="{{ old('kurir') }}"
                         data-old-layanan="{{ old('layanan_kurir') }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-tinta">Pilihan Layanan Kurir</h3>
                            <span class="text-xs tabular-nums text-badan">
                                Total berat paket: <strong class="font-medium text-tinta">{{ number_format($beratTotal, 0, ',', '.') }} g</strong>
                                ({{ number_format($beratTotal / 1000, 2, ',', '.') }} kg)
                            </span>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                            <p id="shipping-status" role="status" class="text-xs text-badan">
                                Pilih alamat pengiriman untuk memuat tarif kurir dari RajaOngkir.
                            </p>
                            <button type="button"
                                    id="btn-retry-shipping"
                                    class="hidden min-h-9 border border-shibori bg-white px-3 text-xs font-medium text-shibori hover:bg-shibori-muda">
                                Coba Lagi
                            </button>
                        </div>

                        <fieldset id="shipping-options-fieldset" class="mt-3 hidden min-w-0">
                            <legend class="sr-only">Pilih layanan kurir pengiriman</legend>
                            <div id="shipping-options" class="space-y-2.5"></div>
                        </fieldset>

                        @error('kurir')
                            <p class="mt-2 text-xs font-medium text-red-800">{{ $message }}</p>
                        @enderror
                        @error('layanan_kurir')
                            <p class="mt-2 text-xs font-medium text-red-800">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- 2B. Panel Info Booth OTS Event --}}
                <section id="panel-ots" aria-labelledby="ots-heading" class="{{ $initialMetode === 'ots_event' ? '' : 'hidden ' }}border border-garis bg-white p-4 sm:p-6">
                    <h2 id="ots-heading" class="font-serif text-xl font-semibold text-tinta">2. Informasi Pengambilan Booth OTS</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                    <div class="mt-4 space-y-2 border border-garis bg-shibori-muda p-4 text-sm text-tinta">
                        @if ($activeEvent)
                            <p><strong class="text-tinta">Event:</strong> {{ $activeEvent->nama_event }}</p>
                            <p><strong class="text-tinta">Lokasi Booth:</strong> {{ $activeEvent->lokasi_booth_ots ?? $activeEvent->lokasi_booth ?? 'Booth Official KamaKu' }}</p>
                            <p><strong class="text-tinta">Periode Event:</strong> {{ $activeEvent->tanggal_mulai }} s/d {{ $activeEvent->tanggal_berakhir ?? $activeEvent->tanggal_selesai }}</p>
                        @else
                            <p class="font-medium text-tinta">Pengambilan Langsung di Booth Official KamaKu</p>
                            <p class="text-xs text-badan">Tunjukkan kode pesanan (invoice) dan identitas pemesan kepada petugas booth saat pengambilan berlangsung. Biaya ongkos kirim Rp 0.</p>
                        @endif
                    </div>
                </section>

                {{-- 3. Metode Pembayaran --}}
                <section id="payment-section" aria-labelledby="payment-heading" class="border border-garis bg-white p-4 sm:p-6">
                    <h2 id="payment-heading" class="font-serif text-xl font-semibold text-tinta">3. Metode Pembayaran</h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                    <p id="payment-status" role="status" class="mt-3 text-xs text-badan">
                        Pilih salah satu metode pembayaran untuk melihat rincian biaya layanan dan melanjutkan pesanan.
                    </p>

                    @if ($groupedPaymentMethods->isEmpty())
                        <div class="mt-4 border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
                            <p>Metode pembayaran belum tersedia saat ini. Silakan hubungi admin.</p>
                        </div>
                    @else
                        <fieldset class="mt-5 min-w-0 space-y-5">
                            <legend class="sr-only">Pilih metode pembayaran</legend>

                            @foreach ($groupedPaymentMethods as $groupName => $methods)
                                <div class="space-y-2.5">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-badan">{{ $groupName }}</h3>
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        @foreach ($methods as $method)
                                            @php
                                                $feePercentAttr = rtrim(rtrim(number_format($method['fee_percent'], 4, '.', ''), '0'), '.');
                                                if ($feePercentAttr === '') {
                                                    $feePercentAttr = '0';
                                                }
                                            @endphp
                                            <label class="flex cursor-pointer items-center justify-between gap-3 border border-garis p-3.5 text-sm has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori">
                                                <span class="flex items-center gap-3">
                                                    <input
                                                        type="radio"
                                                        name="metode_pembayaran"
                                                        value="{{ $method['key'] }}"
                                                        data-label="{{ $method['label'] }}"
                                                        data-fee-flat="{{ $method['fee_flat'] }}"
                                                        data-fee-percent="{{ $feePercentAttr }}"
                                                        class="h-4 w-4 shrink-0 accent-shibori"
                                                        {{ $selectedPaymentMethod === $method['key'] ? 'checked' : '' }}
                                                    >
                                                    <span class="font-medium text-tinta">{{ $method['label'] }}</span>
                                                </span>
                                                <span class="shrink-0 text-xs font-medium tabular-nums text-badan">
                                                    {{ $formatFeeBadge($method['fee_flat'], $method['fee_percent']) }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </fieldset>
                    @endif

                    @error('metode_pembayaran')
                        <p class="mt-3 text-xs font-medium text-red-800">{{ $message }}</p>
                    @enderror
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
                        $varian = $item['nama_varian'] ?? $item['warna'] ?? '-';
                        $spesifikasi = $item['spesifikasi'] ?? $item['ukuran'] ?? '-';
                        $qty = (int) ($item['qty'] ?? 1);
                        $harga = (int) ($item['harga_satuan'] ?? $item['price'] ?? 0);
                        $hargaAsli = (int) ($item['harga_asli'] ?? $harga);
                        $hasItemDiscount = $hargaAsli > $harga;
                    @endphp
                    <li class="py-3 first:pt-0">
                        <div class="flex justify-between gap-3">
                            <span class="font-medium text-tinta">{{ $nama }} <span class="whitespace-nowrap text-badan">&times; {{ $qty }}</span></span>
                            <span class="shrink-0 text-right">
                                <span class="block tabular-nums text-tinta">Rp {{ number_format($harga * $qty, 0, ',', '.') }}</span>
                                @if ($hasItemDiscount)
                                    <span class="block text-xs tabular-nums text-badan line-through">Rp {{ number_format($hargaAsli * $qty, 0, ',', '.') }}</span>
                                @endif
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-badan">{{ $varian }} / {{ $spesifikasi }}</p>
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
                    <dt class="text-badan">Total Berat</dt>
                    <dd class="font-medium tabular-nums text-tinta">{{ number_format($beratTotal, 0, ',', '.') }} gram</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-badan">
                        Ongkos Kirim
                        <span id="summary-courier-label" class="block text-xs font-normal text-badan"></span>
                    </dt>
                    <dd id="summary-ongkir" class="font-medium tabular-nums text-tinta">{{ $initialMetode === 'ots_event' ? 'Rp 0' : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-badan">
                        Biaya Layanan Pembayaran
                        <span id="summary-payment-label" class="block text-xs font-normal text-badan">Pilih metode pembayaran</span>
                    </dt>
                    <dd id="summary-admin-fee" class="font-medium tabular-nums text-tinta">—</dd>
                </div>
            </dl>

            <div class="mt-4 flex items-baseline justify-between gap-3 border border-garis bg-shibori-muda px-4 py-3">
                <span class="text-sm font-medium text-tinta">Total Bayar</span>
                <span id="summary-total" class="font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>

            <button type="submit"
                    id="btn-submit-checkout"
                    form="checkout-form"
                    class="mt-6 flex min-h-11 w-full items-center justify-center bg-shibori px-5 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta disabled:cursor-not-allowed disabled:opacity-60">
                Buat Pesanan &amp; Lanjut Bayar
            </button>
            <p id="summary-note" class="mt-3 text-xs leading-relaxed text-badan">
                Batas waktu pembayaran adalah <strong>1 jam</strong> setelah pesanan dibuat. Total bayar sudah termasuk biaya layanan pembayaran.
            </p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    const metodeRadios = document.querySelectorAll('input[name="metode_pemenuhan"]');
    const addressRadios = document.querySelectorAll('input[name="user_address_id"]');
    const paymentRadios = document.querySelectorAll('input[name="metode_pembayaran"]');
    const panelEkspedisi = document.getElementById('panel-ekspedisi');
    const panelOts = document.getElementById('panel-ots');

    const shippingSection = document.getElementById('shipping-section');
    const statusEl = document.getElementById('shipping-status');
    const retryBtn = document.getElementById('btn-retry-shipping');
    const optionsFieldset = document.getElementById('shipping-options-fieldset');
    const optionsContainer = document.getElementById('shipping-options');

    const paymentSection = document.getElementById('payment-section');
    const paymentStatusEl = document.getElementById('payment-status');

    const kurirInput = document.getElementById('kurir');
    const layananInput = document.getElementById('layanan_kurir');

    const subtotalEl = document.getElementById('summary-subtotal');
    const ongkirEl = document.getElementById('summary-ongkir');
    const courierLabelEl = document.getElementById('summary-courier-label');
    const paymentLabelEl = document.getElementById('summary-payment-label');
    const adminFeeEl = document.getElementById('summary-admin-fee');
    const totalEl = document.getElementById('summary-total');
    const submitBtn = document.getElementById('btn-submit-checkout');

    if (!form || !shippingSection || !statusEl || !optionsContainer || !optionsFieldset || !submitBtn) {
        return;
    }

    const endpoint = shippingSection.dataset.costEndpoint;
    const weightGram = Number(shippingSection.dataset.weight || 0);
    const subtotal = Number(subtotalEl?.dataset.value || 0);
    const canUseOts = Boolean(document.querySelector('input[name="metode_pemenuhan"][value="ots_event"]:not([disabled])'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || form.querySelector('input[name="_token"]')?.value
        || '';

    let pendingOldKurir = (shippingSection.dataset.oldKurir || '').toUpperCase();
    let pendingOldLayanan = (shippingSection.dataset.oldLayanan || '').toUpperCase();

    const cache = new Map();
    let abortController = null;
    let isLoading = false;
    let isSubmitting = false;
    let selectedOption = null;

    const formatRupiah = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(angka) || 0));

    function calcAdminFee(baseAmount, paymentRadio) {
        if (baseAmount <= 0 || !paymentRadio) return 0;
        const flat = Math.max(0, Number(paymentRadio.dataset.feeFlat || 0));
        const percent = Math.max(0, Number(paymentRadio.dataset.feePercent || 0));
        const percentFee = percent > 0 ? Math.ceil(Number((baseAmount * (percent / 100)).toFixed(8))) : 0;
        return flat + percentFee;
    }

    function formatEtd(etd) {
        if (!etd) return 'Estimasi menyusul';
        const cleaned = String(etd).trim().replace(/\bdays?\b/gi, 'hari');
        return `Estimasi ${cleaned}`;
    }

    function getSelectedMetode() {
        return document.querySelector('input[name="metode_pemenuhan"]:checked')?.value || 'ekspedisi';
    }

    function getSelectedAddressRadio() {
        return document.querySelector('input[name="user_address_id"]:checked');
    }

    function getSelectedPaymentRadio() {
        return document.querySelector('input[name="metode_pembayaran"]:checked');
    }

    function setStatus(message, tone = 'normal', showRetry = false) {
        statusEl.textContent = message;
        const toneClass = {
            normal: 'text-badan',
            success: 'text-emerald-950',
            error: 'text-red-800',
        }[tone] || 'text-badan';
        statusEl.className = `text-xs ${toneClass}`;
        if (retryBtn) {
            retryBtn.classList.toggle('hidden', !showRetry);
        }
    }

    function setPaymentStatus(message, tone = 'normal') {
        if (!paymentStatusEl) return;
        paymentStatusEl.textContent = message;
        const toneClass = {
            normal: 'text-badan',
            success: 'text-emerald-950',
            error: 'text-red-800',
        }[tone] || 'text-badan';
        paymentStatusEl.className = `mt-3 text-xs ${toneClass}`;
    }

    function updateSummaryAndSubmit() {
        if (isSubmitting) return;

        const metode = getSelectedMetode();
        const paymentRadio = getSelectedPaymentRadio();
        const paymentLabel = paymentRadio ? (paymentRadio.dataset.label || paymentRadio.value) : 'Pilih metode pembayaran';

        if (metode === 'ots_event') {
            if (ongkirEl) ongkirEl.textContent = formatRupiah(0);
            if (courierLabelEl) courierLabelEl.textContent = 'Ambil di Booth OTS';
            if (kurirInput) kurirInput.value = '';
            if (layananInput) layananInput.value = '';

            if (paymentRadio) {
                const adminFee = calcAdminFee(subtotal, paymentRadio);
                if (adminFeeEl) adminFeeEl.textContent = formatRupiah(adminFee);
                if (paymentLabelEl) paymentLabelEl.textContent = paymentLabel;
                if (totalEl) totalEl.textContent = formatRupiah(subtotal + adminFee);
                submitBtn.disabled = false;
            } else {
                if (adminFeeEl) adminFeeEl.textContent = '—';
                if (paymentLabelEl) paymentLabelEl.textContent = paymentLabel;
                if (totalEl) totalEl.textContent = formatRupiah(subtotal);
                submitBtn.disabled = true;
            }
            return;
        }

        if (selectedOption && !isLoading) {
            const ongkirCost = Number(selectedOption.cost || 0);
            const baseAmount = subtotal + ongkirCost;

            if (kurirInput) kurirInput.value = selectedOption.code;
            if (layananInput) layananInput.value = selectedOption.service;
            if (ongkirEl) ongkirEl.textContent = formatRupiah(ongkirCost);
            if (courierLabelEl) courierLabelEl.textContent = `${selectedOption.code} - ${selectedOption.service}`;

            if (paymentRadio) {
                const adminFee = calcAdminFee(baseAmount, paymentRadio);
                if (adminFeeEl) adminFeeEl.textContent = formatRupiah(adminFee);
                if (paymentLabelEl) paymentLabelEl.textContent = paymentLabel;
                if (totalEl) totalEl.textContent = formatRupiah(baseAmount + adminFee);
                submitBtn.disabled = false;
            } else {
                if (adminFeeEl) adminFeeEl.textContent = '—';
                if (paymentLabelEl) paymentLabelEl.textContent = paymentLabel;
                if (totalEl) totalEl.textContent = formatRupiah(baseAmount);
                submitBtn.disabled = true;
            }
        } else {
            if (kurirInput) kurirInput.value = '';
            if (layananInput) layananInput.value = '';
            if (ongkirEl) ongkirEl.textContent = isLoading ? 'Menghitung...' : '—';
            if (courierLabelEl) courierLabelEl.textContent = isLoading ? '' : 'Pilih layanan kurir';
            if (adminFeeEl) adminFeeEl.textContent = isLoading ? 'Menghitung...' : '—';
            if (paymentLabelEl) paymentLabelEl.textContent = paymentLabel;
            if (totalEl) totalEl.textContent = formatRupiah(subtotal);
            submitBtn.disabled = true;
        }
    }

    function renderOptions(options) {
        optionsContainer.textContent = '';
        selectedOption = null;

        if (!Array.isArray(options) || options.length === 0) {
            optionsFieldset.classList.add('hidden');
            const emptyMsg = canUseOts
                ? 'Tidak ada layanan kurir yang tersedia untuk alamat dan berat ini. Coba alamat lain atau pilih ambil di Booth OTS.'
                : 'Tidak ada layanan kurir yang tersedia untuk alamat dan berat ini. Silakan coba alamat lain.';
            setStatus(emptyMsg, 'error', true);
            updateSummaryAndSubmit();
            return;
        }

        let defaultIdx = 0;
        if (pendingOldKurir && pendingOldLayanan) {
            const matchedIdx = options.findIndex(
                (opt) => String(opt.code).toUpperCase() === pendingOldKurir
                    && String(opt.service).toUpperCase() === pendingOldLayanan
            );
            if (matchedIdx >= 0) {
                defaultIdx = matchedIdx;
            }
            pendingOldKurir = '';
            pendingOldLayanan = '';
        }

        options.forEach((opt, idx) => {
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-start justify-between gap-3 border border-garis p-3.5 text-sm has-[:checked]:border-shibori has-[:checked]:bg-shibori-muda has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-shibori';

            const left = document.createElement('div');
            left.className = 'flex items-start gap-3';

            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'shipping_service_choice';
            radio.value = `${opt.code}|${opt.service}`;
            radio.className = 'mt-1 h-4 w-4 accent-shibori';
            radio.checked = idx === defaultIdx;

            const info = document.createElement('div');

            const title = document.createElement('p');
            title.className = 'font-medium text-tinta';
            title.textContent = `${opt.code} — ${opt.service}`;
            info.appendChild(title);

            const metaParts = [];
            if (opt.description) metaParts.push(opt.description);
            metaParts.push(formatEtd(opt.etd));

            const meta = document.createElement('p');
            meta.className = 'mt-0.5 text-xs text-badan';
            meta.textContent = metaParts.join(' · ');
            info.appendChild(meta);

            left.appendChild(radio);
            left.appendChild(info);

            const price = document.createElement('span');
            price.className = 'shrink-0 font-medium tabular-nums text-tinta';
            price.textContent = formatRupiah(opt.cost);

            label.appendChild(left);
            label.appendChild(price);
            optionsContainer.appendChild(label);

            radio.addEventListener('change', () => {
                if (radio.checked) {
                    selectedOption = opt;
                    updateSummaryAndSubmit();
                }
            });
        });

        selectedOption = options[defaultIdx];
        optionsFieldset.classList.remove('hidden');
        setStatus(`Menampilkan ${options.length} layanan kurir tersedia (diurutkan dari termurah).`, 'success', false);
        updateSummaryAndSubmit();
    }

    async function loadShippingOptions(forceRefresh = false) {
        if (getSelectedMetode() !== 'ekspedisi') {
            return;
        }

        const addressRadio = getSelectedAddressRadio();
        if (!addressRadio) {
            selectedOption = null;
            optionsFieldset.classList.add('hidden');
            setStatus('Tambahkan atau pilih alamat pengiriman terlebih dahulu untuk menghitung ongkos kirim.', 'error', false);
            updateSummaryAndSubmit();
            return;
        }

        const addressId = addressRadio.value;
        const destinationId = (addressRadio.dataset.destinationId || '').trim();

        if (!destinationId) {
            selectedOption = null;
            optionsFieldset.classList.add('hidden');
            setStatus('Alamat ini belum terhubung ke RajaOngkir. Klik Edit lalu pilih kelurahan/kode pos dari daftar saran.', 'error', false);
            updateSummaryAndSubmit();
            return;
        }

        if (weightGram <= 0) {
            selectedOption = null;
            optionsFieldset.classList.add('hidden');
            setStatus('Berat produk di keranjang belum valid, ongkos kirim tidak dapat dihitung.', 'error', false);
            updateSummaryAndSubmit();
            return;
        }

        const cacheKey = `${addressId}:${weightGram}`;
        if (!forceRefresh && cache.has(cacheKey)) {
            isLoading = false;
            renderOptions(cache.get(cacheKey));
            return;
        }

        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        isLoading = true;
        selectedOption = null;
        optionsFieldset.classList.add('hidden');
        setStatus('Menghitung tarif ongkos kirim dari RajaOngkir...', 'normal', false);
        updateSummaryAndSubmit();

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    address_id: Number(addressId),
                    weight: weightGram,
                }),
                signal: abortController.signal,
            });

            if (response.status === 419 || response.status === 401) {
                isLoading = false;
                setStatus('Sesi kamu sudah habis. Muat ulang halaman lalu login kembali.', 'error', false);
                updateSummaryAndSubmit();
                return;
            }

            if (response.status === 429) {
                isLoading = false;
                setStatus('Terlalu banyak permintaan cek ongkir. Tunggu beberapa detik lalu klik Coba Lagi.', 'error', true);
                updateSummaryAndSubmit();
                return;
            }

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                isLoading = false;
                setStatus(payload.message || 'Gagal menghitung ongkos kirim saat ini. Silakan coba lagi.', 'error', true);
                updateSummaryAndSubmit();
                return;
            }

            const list = Array.isArray(payload.data) ? payload.data : [];
            cache.set(cacheKey, list);
            isLoading = false;
            renderOptions(list);
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            isLoading = false;
            setStatus('Koneksi ke layanan ongkos kirim terganggu. Periksa jaringan lalu klik Coba Lagi.', 'error', true);
            updateSummaryAndSubmit();
        }
    }

    function syncMetode() {
        const selected = getSelectedMetode();

        if (selected === 'ots_event') {
            if (abortController) abortController.abort();
            isLoading = false;
            panelEkspedisi?.classList.add('hidden');
            panelOts?.classList.remove('hidden');
            updateSummaryAndSubmit();
        } else {
            panelEkspedisi?.classList.remove('hidden');
            panelOts?.classList.add('hidden');
            loadShippingOptions(false);
        }
    }

    metodeRadios.forEach((radio) => radio.addEventListener('change', syncMetode));
    addressRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (getSelectedMetode() === 'ekspedisi') {
                loadShippingOptions(false);
            }
        });
    });

    paymentRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.checked) {
                setPaymentStatus(`Metode dipilih: ${radio.dataset.label || radio.value}. Biaya layanan dihitung otomatis di Ringkasan Pesanan.`, 'success');
                updateSummaryAndSubmit();
            }
        });
    });

    retryBtn?.addEventListener('click', () => loadShippingOptions(true));

    form.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        if (getSelectedMetode() === 'ekspedisi') {
            if (!getSelectedAddressRadio() || !kurirInput?.value || !layananInput?.value) {
                event.preventDefault();
                setStatus('Pilih alamat pengiriman dan salah satu layanan kurir terlebih dahulu.', 'error', false);
                shippingSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
        }

        if (!getSelectedPaymentRadio()) {
            event.preventDefault();
            setPaymentStatus('Pilih salah satu metode pembayaran terlebih dahulu.', 'error');
            paymentSection?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        isSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses Pesanan...';
    });

    const initialPaymentRadio = getSelectedPaymentRadio();
    if (initialPaymentRadio) {
        setPaymentStatus(`Metode dipilih: ${initialPaymentRadio.dataset.label || initialPaymentRadio.value}. Biaya layanan dihitung otomatis di Ringkasan Pesanan.`, 'success');
    }

    syncMetode();
});
</script>
@endpush