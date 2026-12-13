@extends('layouts.app')

@section('title', $product->nama_produk . ' | KamaKu')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    {{-- Breadcrumb --}}
    <nav class="mb-6 flex items-center gap-2 text-sm text-stone-500">
        <a href="{{ route('home') }}" class="hover:text-sogan">Beranda</a>
        <span>/</span>
        <a href="{{ route('products.index') }}" class="hover:text-sogan">Katalog</a>
        <span>/</span>
        <span class="font-medium text-tinta">{{ $product->nama_produk }}</span>
    </nav>

    <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
        {{-- Kolom Kiri: Foto Produk & Size Chart --}}
        <div class="space-y-4">
            <div class="aspect-[4/5] w-full overflow-hidden border border-stone-200 bg-stone-100">
                @if($product->foto_produk)
                    <img src="{{ asset('storage/' . $product->foto_produk) }}"
                         alt="{{ $product->nama_produk }}"
                         class="h-full w-full object-cover">
                @else
                    <div class="flex h-full items-center justify-center text-sm text-stone-400">
                        Foto belum tersedia
                    </div>
                @endif
            </div>

            @if($product->size_chart)
                <details class="border border-stone-200 bg-white p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-tinta">
                        Lihat Panduan Ukuran (Size Chart)
                    </summary>
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $product->size_chart) }}"
                             alt="Size Chart {{ $product->nama_produk }}"
                             class="w-full border border-stone-100">
                    </div>
                </details>
            @endif
        </div>

        {{-- Kolom Kanan: Detail Produk & Pemilih Varian --}}
        <div class="flex flex-col">
            {{-- Lencana Status PO & Event --}}
            <div class="flex flex-wrap items-center gap-2">
                @if($product->po_status === 'open')
                    <span class="bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">PO Dibuka</span>
                @elseif($product->po_status === 'coming_soon')
                    <span class="bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Segera Buka</span>
                @else
                    <span class="bg-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-700">PO Ditutup</span>
                @endif

                @if($product->event)
                    <span class="border border-sogan/30 bg-sogan/5 px-2.5 py-1 text-xs font-medium text-sogan">
                        Event: {{ $product->event->nama_event }}
                    </span>
                @endif

                @foreach($product->categories as $category)
                    <span class="bg-stone-100 px-2.5 py-1 text-xs text-stone-600">{{ $category->nama_kategori }}</span>
                @endforeach
            </div>

            <h1 class="mt-3 font-serif text-3xl font-semibold text-tinta">{{ $product->nama_produk }}</h1>

            @if($product->tagline)
                <p class="mt-1 text-sm italic text-stone-600">{{ $product->tagline }}</p>
            @endif

            {{-- Blok Harga Dinamis (Diperbarui via fetch) --}}
            @php
                $firstVariant = $product->variants->first();
            @endphp
            <div class="mt-5 border-y border-stone-200 py-4">
                @if($firstVariant)
                    <div class="flex items-baseline gap-3">
                        <span id="variant-active-price" class="text-2xl font-bold text-sogan">
                            Rp {{ number_format((float) $firstVariant->harga_aktif, 0, ',', '.') }}
                        </span>
                        <span id="variant-normal-price"
                              class="text-sm text-stone-400 line-through {{ $firstVariant->harga_diskon ? '' : 'hidden' }}">
                            Rp {{ number_format((float) $firstVariant->harga_normal, 0, ',', '.') }}
                        </span>
                    </div>
                @else
                    <p class="text-sm text-stone-500">Varian harga belum diatur.</p>
                @endif

                <div class="mt-2 flex flex-wrap gap-4 text-xs text-stone-600">
                    @if($product->estimasi_produksi)
                        <span>Estimasi Produksi: <strong>{{ $product->estimasi_produksi }}</strong></span>
                    @endif
                    @if($product->tanggal_tutup_po)
                        <span>Tutup PO: <strong>{{ $product->tanggal_tutup_po->format('d M Y, H:i') }} WIB</strong></span>
                    @endif
                </div>
            </div>

            {{-- Form Pilih Varian & Tambah ke Keranjang --}}
            @if($product->variants->isNotEmpty())
                <form id="add-to-cart-form"
                      action="{{ route('customer.cart.index') }}"
                      method="POST"
                      data-product-id="{{ $product->id }}"
                      data-endpoint-template="{{ url('/api/products/' . $product->id . '/variants/__VARIANT_ID__') }}"
                      class="mt-6 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" id="selected-variant-id" value="{{ $firstVariant->id }}">

                    {{-- Pilihan Varian (Warna - Ukuran) --}}
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label class="text-sm font-semibold text-tinta">Pilih Varian (Warna & Ukuran)</label>
                            <span id="variant-stock-badge"
                                  class="text-xs font-semibold {{ ($firstVariant->sisa_kuota === null || $firstVariant->sisa_kuota > 0) ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ ($firstVariant->sisa_kuota === null || $firstVariant->sisa_kuota > 0) ? 'Tersedia' : 'Kuota Penuh' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3" id="variant-options">
                            @foreach($product->variants as $variant)
                                @php
                                    $habis = $variant->sisa_kuota !== null && $variant->sisa_kuota <= 0;
                                @endphp
                                <button type="button"
                                        data-variant-id="{{ $variant->id }}"
                                        class="variant-btn border px-3 py-2.5 text-left text-sm transition {{ $loop->first ? 'border-sogan bg-sogan/5 font-semibold text-sogan' : 'border-stone-300 bg-white text-tinta hover:border-sogan' }} {{ $habis ? 'opacity-50' : '' }}">
                                    <span class="block">{{ $variant->warna }} — {{ $variant->ukuran }}</span>
                                    <span class="mt-0.5 block text-xs {{ $habis ? 'text-red-600' : 'text-stone-500' }}">
                                        {{ $habis ? 'Kuota Penuh' : 'Rp ' . number_format((float) $variant->harga_aktif, 0, ',', '.') }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Input Jumlah (Qty) --}}
                    <div>
                        <label for="order-qty" class="block text-sm font-semibold text-tinta">
                            Jumlah Pesanan
                            <span id="max-qty-hint" class="font-normal text-xs text-stone-500">
                                (Maks. {{ $product->maks_qty_per_order ?? 10 }} pcs/order)
                            </span>
                        </label>
                        <div class="mt-2 flex items-center gap-3">
                            <input type="number"
                                   id="order-qty"
                                   name="qty"
                                   value="1"
                                   min="1"
                                   max="{{ $product->maks_qty_per_order ?? 10 }}"
                                   class="w-28 border border-stone-300 px-3 py-2 text-sm text-tinta focus:border-sogan focus:outline-none">
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="pt-2">
                        @auth
                            <button type="submit"
                                    id="submit-cart-btn"
                                    {{ $product->po_status !== 'open' ? 'disabled' : '' }}
                                    class="flex min-h-11 w-full items-center justify-center bg-sogan px-6 text-sm font-semibold text-white transition hover:bg-sogan-tua disabled:cursor-not-allowed disabled:bg-stone-300">
                                {{ $product->po_status === 'open' ? 'Tambah ke Keranjang Pre-Order' : 'Pre-Order Tidak Tersedia' }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                               class="flex min-h-11 w-full items-center justify-center bg-sogan px-6 text-sm font-semibold text-white transition hover:bg-sogan-tua">
                                Masuk untuk Memesan Pre-Order
                            </a>
                        @endauth
                    </div>
                </form>
            @endif

            {{-- Narasi & Isi Paket --}}
            <div class="mt-8 space-y-4 border-t border-stone-200 pt-6 text-sm leading-relaxed text-stone-700">
                @if($product->narasi)
                    <div>
                        <h2 class="font-semibold text-tinta">Tentang Koleksi Ini</h2>
                        <p class="mt-1 whitespace-pre-line">{{ $product->narasi }}</p>
                    </div>
                @endif

                @if($product->isi_paket)
                    <div>
                        <h2 class="font-semibold text-tinta">Isi dalam Paket</h2>
                        <p class="mt-1 whitespace-pre-line">{{ $product->isi_paket }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/product-detail.js') }}" defer></script>
@endpush