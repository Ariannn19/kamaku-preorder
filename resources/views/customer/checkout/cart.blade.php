@extends('layouts.app')

@section('title', 'Keranjang Pre-Order | KamaKu')
@section('description', 'Tinjau item pre-order batik KamaKu sebelum melanjutkan ke proses checkout.')

@section('content')
@php
    $items = collect($cartItems ?? session('cart', []));
    $subtotal = $items->sum(fn ($item) => ((float) ($item['harga_satuan'] ?? $item['price'] ?? 0)) * ((int) ($item['qty'] ?? 1)));
@endphp

<div class="space-y-8">
    <div class="border-b border-garis pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-tinta">Keranjang</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Keranjang Pre-Order</h1>
        <p class="mt-1 text-sm text-badan">Pastikan ukuran, warna, dan jumlah pesanan sudah sesuai sebelum melakukan checkout.</p>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            {{ session('error') }}
        </div>
    @endif

    @if ($items->isEmpty())
        <section class="border border-garis bg-white px-6 py-12 text-center">
            <h2 class="font-serif text-xl font-semibold text-tinta">Keranjang kamu masih kosong</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-badan">Jelajahi koleksi batik pre-order KamaKu dan pilih varian warna serta ukuran yang tersedia.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                Lihat Katalog Produk
            </a>
        </section>
    @else
        <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr]">
            {{-- Daftar Item Keranjang --}}
            <section aria-labelledby="daftar-item-heading" class="space-y-4">
                <h2 id="daftar-item-heading" class="sr-only">Daftar Item di Keranjang</h2>

                @foreach ($items as $key => $item)
                    @php
                        $itemId = $item['variant_id'] ?? $item['product_variant_id'] ?? $key;
                        $namaProduk = $item['nama_produk'] ?? $item['name'] ?? 'Produk Batik KamaKu';
                        $warna = $item['warna'] ?? '-';
                        $ukuran = $item['ukuran'] ?? '-';
                        $harga = (float) ($item['harga_satuan'] ?? $item['price'] ?? 0);
                        $qty = (int) ($item['qty'] ?? 1);
                        $maxQty = (int) ($item['max_qty'] ?? 99);
                        $gambar = $item['gambar'] ?? $item['image'] ?? null;
                        $eventNama = $item['event_nama'] ?? null;
                    @endphp

                    <article class="flex flex-col gap-4 border border-garis bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex gap-4">
                            <div class="h-24 w-20 shrink-0 border border-garis bg-shibori-muda">
                                @if ($gambar)
                                    <img src="{{ asset('storage/' . ltrim($gambar, '/')) }}" alt="{{ $namaProduk }}" width="160" height="192" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xs text-badan">KamaKu</div>
                                @endif
                            </div>

                            <div class="min-w-0 space-y-1">
                                @if ($eventNama)
                                    <span class="inline-block border border-shibori bg-shibori-muda px-2 py-0.5 text-[11px] font-medium text-shibori">
                                        PO Event: {{ $eventNama }}
                                    </span>
                                @endif
                                <h3 class="font-serif text-lg font-semibold leading-snug text-tinta">{{ $namaProduk }}</h3>
                                <p class="text-xs text-badan">Warna: <span class="text-tinta">{{ $warna }}</span> &middot; Ukuran: <span class="text-tinta">{{ $ukuran }}</span></p>
                                <p class="pt-1 text-sm font-medium tabular-nums text-tinta">Rp {{ number_format($harga, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 border-t border-garis pt-3 sm:justify-end sm:border-t-0 sm:pt-0">
                            <form method="POST" action="{{ Route::has('customer.cart.update') ? route('customer.cart.update', $itemId) : '#' }}" class="flex items-center border border-slate-500">
                                @csrf
                                @method('PATCH')
                                <label for="qty-{{ $itemId }}" class="sr-only">Jumlah {{ $namaProduk }}</label>
                                <input
                                    id="qty-{{ $itemId }}"
                                    name="qty"
                                    type="number"
                                    min="1"
                                    max="{{ $maxQty }}"
                                    value="{{ $qty }}"
                                    onchange="if(this.form.getAttribute('action') !== '#') this.form.submit()"
                                    class="min-h-11 w-16 border-0 bg-white px-2 text-center text-sm tabular-nums text-tinta focus:outline-none focus:ring-2 focus:ring-inset focus:ring-shibori"
                                >
                                <button type="submit" aria-label="Ubah jumlah {{ $namaProduk }}" class="min-h-11 border-l border-slate-500 px-3 text-sm font-medium text-tinta hover:bg-shibori-muda">
                                    Ubah
                                </button>
                            </form>

                            <form method="POST" action="{{ Route::has('customer.cart.destroy') ? route('customer.cart.destroy', $itemId) : '#' }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus {{ $namaProduk }} dari keranjang" class="min-h-11 px-2 text-sm text-red-800 underline underline-offset-4 hover:text-red-950">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Ringkasan Belanja --}}
            <aside aria-labelledby="ringkasan-keranjang" class="h-fit border border-garis bg-white p-4 sm:p-6 lg:sticky lg:top-6">
                <h2 id="ringkasan-keranjang" class="font-serif text-xl font-semibold text-tinta">Ringkasan Keranjang</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                <dl class="mt-5 space-y-3 border-b border-garis pb-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Total Item</dt>
                        <dd class="font-medium tabular-nums text-tinta">{{ $items->sum(fn ($i) => (int) ($i['qty'] ?? 1)) }} pcs</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Subtotal Produk</dt>
                        <dd class="font-medium tabular-nums text-tinta">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Ongkos Kirim</dt>
                        <dd class="text-right text-badan">Dihitung saat checkout</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between gap-3 border border-garis bg-shibori-muda px-4 py-3">
                    <span class="text-sm font-medium text-tinta">Estimasi Total</span>
                    <span class="font-serif text-xl font-semibold tabular-nums text-tinta">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                <a href="{{ route('customer.checkout.index') }}" class="mt-6 flex min-h-11 w-full items-center justify-center bg-shibori px-5 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                    Lanjut ke Checkout
                </a>
                <a href="{{ route('products.index') }}" class="mt-3 flex min-h-11 w-full items-center justify-center border border-shibori px-5 text-sm font-medium text-shibori hover:bg-shibori-muda">
                    Tambah Produk Lain
                </a>
            </aside>
        </div>
    @endif
</div>
@endsection
