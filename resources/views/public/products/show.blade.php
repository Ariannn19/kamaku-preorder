@extends('layouts.app')

@section('title', $product->nama_produk . ' | KamaKu')

@section('content')
<div class="py-2">
    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-badan">
        <a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-shibori hover:underline">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('products.index') }}" class="inline-flex min-h-8 items-center hover:text-shibori hover:underline">Katalog</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" class="font-medium text-tinta">{{ $product->nama_produk }}</span>
    </nav>

    <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
        {{-- Kolom Kiri: Foto Produk & Size Chart --}}
        <div class="space-y-4">
            <div class="aspect-[4/5] w-full overflow-hidden border border-garis bg-shibori-muda">
                @if($product->foto_produk)
                    <img src="{{ asset('storage/' . $product->foto_produk) }}"
                         alt="{{ $product->nama_produk }}"
                         width="800"
                         height="1000"
                         fetchpriority="high"
                         class="h-full w-full object-cover">
                @else
                    <div class="flex h-full items-center justify-center text-sm text-badan">
                        Foto belum tersedia
                    </div>
                @endif
            </div>

            @if($product->size_chart)
                <details class="border border-garis bg-white p-4">
                    <summary class="flex min-h-11 items-center text-sm font-semibold text-tinta">
                        Lihat Panduan Ukuran (Size Chart)
                    </summary>
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $product->size_chart) }}"
                             alt="Size Chart {{ $product->nama_produk }}"
                             loading="lazy"
                             class="w-full border border-garis">
                    </div>
                </details>
            @endif
        </div>

        {{-- Kolom Kanan: Detail Produk & Pemilih Varian --}}
        <div class="flex flex-col">
            {{-- Lencana Status PO & Event --}}
            <div class="flex flex-wrap items-center gap-2">
                @if($product->po_status === 'open')
                    <span class="border border-shibori bg-shibori px-2.5 py-1 text-xs font-semibold text-white">PO Dibuka</span>
                @elseif($product->po_status === 'coming_soon')
                    <span class="border border-shibori bg-white px-2.5 py-1 text-xs font-semibold text-shibori">Segera Buka</span>
                @else
                    <span class="border border-garis bg-shibori-muda px-2.5 py-1 text-xs font-semibold text-badan">PO Ditutup</span>
                @endif

                @if($product->event)
                    <span class="border border-shibori bg-shibori-muda px-2.5 py-1 text-xs font-medium text-shibori">
                        Event: {{ $product->event->nama_event }}
                    </span>
                @endif

                @foreach($product->categories as $category)
                    <span class="border border-garis bg-white px-2.5 py-1 text-xs text-badan">{{ $category->nama_kategori }}</span>
                @endforeach
            </div>

            <h1 class="mt-3 font-serif text-3xl font-semibold text-tinta">{{ $product->nama_produk }}</h1>

            @if($product->tagline)
                <p class="mt-1 text-sm italic text-badan">{{ $product->tagline }}</p>
            @endif

            {{-- Blok Harga Dinamis (Diperbarui via fetch) --}}
            @php
                $firstVariant = $product->variants->first();
            @endphp
            <div class="mt-5 border-y border-garis py-4">
                @if($firstVariant)
                    <div class="flex items-baseline gap-3">
                        <span id="variant-active-price" class="text-2xl font-semibold tabular-nums text-shibori">
                            Rp {{ number_format((float) $firstVariant->harga_aktif, 0, ',', '.') }}
                        </span>
                        <span id="variant-normal-price"
                              class="text-sm tabular-nums text-badan line-through {{ $firstVariant->harga_diskon ? '' : 'hidden' }}">
                            Rp {{ number_format((float) $firstVariant->harga_normal, 0, ',', '.') }}
                        </span>
                    </div>
                @else
                    <p class="text-sm text-badan">Varian harga belum diatur.</p>
                @endif

                <div class="mt-2 flex flex-wrap gap-4 text-xs text-badan">
                    @if($product->estimasi_produksi)
                        <span>Estimasi Produksi: <strong class="text-tinta">{{ $product->estimasi_produksi }}</strong></span>
                    @endif
                    @if($product->tanggal_tutup_po)
                        <span>Tutup PO: <strong class="tabular-nums text-tinta">{{ $product->tanggal_tutup_po->format('d M Y, H:i') }} WIB</strong></span>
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
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <p id="variant-label" class="text-sm font-semibold text-tinta">Pilih Varian (Warna & Ukuran)</p>
                            <span id="variant-stock-badge"
                                  class="text-xs font-semibold {{ ($firstVariant->sisa_kuota === null || $firstVariant->sisa_kuota > 0) ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ ($firstVariant->sisa_kuota === null || $firstVariant->sisa_kuota > 0) ? 'Tersedia' : 'Kuota Penuh' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3" id="variant-options" role="group" aria-labelledby="variant-label">
                            @foreach($product->variants as $variant)
                                @php
                                    $habis = $variant->sisa_kuota !== null && $variant->sisa_kuota <= 0;
                                @endphp
                                <button type="button"
                                        data-variant-id="{{ $variant->id }}"
                                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                        class="variant-btn min-h-11 border px-3 py-2.5 text-left text-sm {{ $loop->first ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-slate-500 bg-white text-tinta hover:border-shibori' }} {{ $habis ? 'opacity-75' : '' }}">
                                    <span class="block">{{ $variant->warna }} / {{ $variant->ukuran }}</span>
                                    <span class="mt-0.5 block text-xs tabular-nums {{ $habis ? 'text-red-700' : 'text-badan' }}">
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
                            <span id="max-qty-hint" class="text-xs font-normal text-badan">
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
                                   class="min-h-11 w-28 border border-slate-500 bg-white px-3 py-2 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori disabled:bg-slate-100 disabled:text-badan">
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="pt-2">
                        @auth
                            <button type="submit"
                                    id="submit-cart-btn"
                                    {{ $product->po_status !== 'open' ? 'disabled' : '' }}
                                    class="flex min-h-11 w-full items-center justify-center bg-shibori px-6 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-700">
                                {{ $product->po_status === 'open' ? 'Tambah ke Keranjang Pre-Order' : 'Pre-Order Tidak Tersedia' }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                               class="flex min-h-11 w-full items-center justify-center bg-shibori px-6 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta">
                                Masuk untuk Memesan Pre-Order
                            </a>
                        @endauth
                    </div>
                </form>
            @endif

            {{-- Narasi & Isi Paket --}}
            <div class="mt-8 space-y-4 border-t border-garis pt-6 text-sm leading-relaxed text-badan">
                @if($product->narasi)
                    <div>
                        <h2 class="font-serif text-lg font-semibold text-tinta">Tentang Koleksi Ini</h2>
                        <p class="mt-1 whitespace-pre-line">{{ $product->narasi }}</p>
                    </div>
                @endif

                @if($product->isi_paket)
                    <div>
                        <h2 class="font-serif text-lg font-semibold text-tinta">Isi dalam Paket</h2>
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
