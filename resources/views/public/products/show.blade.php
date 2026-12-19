@extends('layouts.app')

@section('title', $product->nama_produk . ' | KamaKu')

@section('content')
@php
    $resolveFoto = fn (?string $path): string => $path
        ? (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '/']) ? $path : asset('storage/' . ltrim($path, '/')))
        : '';

    $isPoOpen = $product->po_status === 'open';
    $maksPerOrder = ((int) ($product->maks_qty_per_order ?? 0)) > 0
        ? (int) $product->maks_qty_per_order
        : null;

    $isDetailAvailable = fn ($detail): bool => (bool) $detail->is_active
        && ($detail->quantity === null || ((int) $detail->quantity - (int) $detail->quantity_terpakai) > 0);

    $activeVariants = $product->variants->where('is_active', true)->values();

    $firstVariant = $activeVariants->first(
        fn ($variant) => $variant->details->where('is_active', true)->contains($isDetailAvailable)
    ) ?? $activeVariants->first();

    $firstDetails = $firstVariant
        ? $firstVariant->details->where('is_active', true)->sortBy('id')->values()
        : collect();
    $firstDetail = $firstDetails->first($isDetailAvailable) ?? $firstDetails->first();

    $firstHargaAsli = $firstDetail ? (int) $firstDetail->harga_asli : 0;
    $firstHargaPromo = ($firstDetail && $firstDetail->harga_promo !== null) ? (int) $firstDetail->harga_promo : null;
    $firstHasDiscount = $firstHargaPromo !== null && $firstHargaPromo < $firstHargaAsli;
    $firstHargaAktif = $firstHasDiscount ? $firstHargaPromo : $firstHargaAsli;
    $firstPersenDiskon = ($firstHasDiscount && $firstHargaAsli > 0)
        ? (int) round((($firstHargaAsli - $firstHargaAktif) / $firstHargaAsli) * 100)
        : 0;

    $firstSisaQty = ($firstDetail && $firstDetail->quantity !== null)
        ? max(0, (int) $firstDetail->quantity - (int) $firstDetail->quantity_terpakai)
        : null;
    $firstAvailable = $firstDetail ? ($firstSisaQty === null || $firstSisaQty > 0) : false;
    $firstCanOrder = $isPoOpen && $firstAvailable;

    $firstMaxQty = match (true) {
        ! $firstAvailable => 0,
        $maksPerOrder !== null && $firstSisaQty !== null => max(1, min($maksPerOrder, $firstSisaQty)),
        $maksPerOrder !== null => $maksPerOrder,
        $firstSisaQty !== null => max(1, $firstSisaQty),
        default => 99,
    };

    $defaultFotoUrl = $resolveFoto($product->foto_produk);
    $firstVariantFotoUrl = $resolveFoto($firstVariant?->foto_varian);
    $initialFotoUrl = $firstVariantFotoUrl ?: $defaultFotoUrl;
    $fallbackFotoUrl = $defaultFotoUrl ?: $initialFotoUrl;
    $sizeChartUrl = $resolveFoto($product->size_chart);
    $cartStoreUrl = Route::has('customer.cart.store') ? route('customer.cart.store') : url('/customer/keranjang');
@endphp

<div class="py-2">
    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-badan">
        <a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-shibori hover:underline">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('products.index') }}" class="inline-flex min-h-8 items-center hover:text-shibori hover:underline">Katalog</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" class="font-medium text-tinta">{{ $product->nama_produk }}</span>
    </nav>

    @if (session('error'))
        <div role="alert" class="mb-6 border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success'))
        <div role="status" class="mb-6 border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
        {{-- Kolom Kiri: Foto Produk & Size Chart --}}
        <div class="space-y-4">
            <div class="aspect-[4/5] w-full overflow-hidden border border-garis bg-shibori-muda">
                @if ($initialFotoUrl)
                    <img id="product-main-image"
                         src="{{ $initialFotoUrl }}"
                         data-default-src="{{ $fallbackFotoUrl }}"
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

            @if ($sizeChartUrl)
                <details class="border border-garis bg-white p-4">
                    <summary class="flex min-h-11 items-center text-sm font-semibold text-tinta">
                        Lihat Panduan Ukuran (Size Chart)
                    </summary>
                    <div class="mt-3">
                        <img src="{{ $sizeChartUrl }}"
                             alt="Size Chart {{ $product->nama_produk }}"
                             loading="lazy"
                             class="w-full border border-garis">
                    </div>
                </details>
            @endif
        </div>

        {{-- Kolom Kanan: Detail Produk & Pemilih Variant -> Detail --}}
        <div class="flex flex-col">
            {{-- Lencana Status PO, Event/General & Kategori --}}
            <div class="flex flex-wrap items-center gap-2">
                @if ($product->po_status === 'open')
                    <span class="border border-shibori bg-shibori px-2.5 py-1 text-xs font-semibold text-white">PO Dibuka</span>
                @elseif ($product->po_status === 'coming_soon')
                    <span class="border border-shibori bg-white px-2.5 py-1 text-xs font-semibold text-shibori">Segera Buka</span>
                @else
                    <span class="border border-garis bg-shibori-muda px-2.5 py-1 text-xs font-semibold text-badan">PO Ditutup</span>
                @endif

                @if ($product->event)
                    <span class="border border-shibori bg-shibori-muda px-2.5 py-1 text-xs font-medium text-shibori">
                        Event: {{ $product->event->nama_event }}
                    </span>
                @else
                    <span class="border border-garis bg-white px-2.5 py-1 text-xs font-medium text-badan">
                        Katalog General
                    </span>
                @endif

                @foreach ($product->categories as $category)
                    <span class="border border-garis bg-white px-2.5 py-1 text-xs text-badan">{{ $category->nama_kategori }}</span>
                @endforeach
            </div>

            <h1 class="mt-3 font-serif text-3xl font-semibold text-tinta">{{ $product->nama_produk }}</h1>

            @if ($product->tagline)
                <p class="mt-1 text-sm italic text-badan">{{ $product->tagline }}</p>
            @endif

            {{-- Blok Harga Dinamis (Diperbarui via fetch saat pilih Variant / Detail) --}}
            <div class="mt-5 border-y border-garis py-4">
                <div class="flex flex-wrap items-baseline gap-3">
                    <span id="variant-active-price" class="text-2xl font-semibold tabular-nums text-shibori">
                        {{ $firstDetail ? 'Rp ' . number_format($firstHargaAktif, 0, ',', '.') : 'Rp 0' }}
                    </span>
                    <span id="variant-normal-price"
                          class="text-sm tabular-nums text-badan line-through {{ $firstHasDiscount ? '' : 'hidden' }}">
                        {{ $firstDetail ? 'Rp ' . number_format($firstHargaAsli, 0, ',', '.') : '' }}
                    </span>
                    <span id="variant-discount-badge"
                          class="border border-red-800 bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-950 {{ $firstHasDiscount ? '' : 'hidden' }}">
                        {{ $firstPersenDiskon > 0 ? 'Hemat ' . $firstPersenDiskon . '%' : 'Promo' }}
                    </span>
                </div>

                @if (! $firstVariant)
                    <p class="mt-1 text-sm text-badan">Varian harga belum diatur.</p>
                @elseif (! $firstDetail)
                    <p class="mt-1 text-xs text-badan">Spesifikasi/ukuran belum diatur pada varian ini.</p>
                @endif

                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-badan">
                    <span>Berat: <strong id="variant-weight" class="tabular-nums text-tinta">{{ $firstDetail ? number_format((int) $firstDetail->berat_gram, 0, ',', '.') . ' gram' : '-' }}</strong></span>
                    @if ($product->estimasi_produksi)
                        <span>Estimasi Produksi: <strong class="text-tinta">{{ $product->estimasi_produksi }}</strong></span>
                    @endif
                    @if ($product->tanggal_tutup_po)
                        <span>Tutup PO: <strong class="tabular-nums text-tinta">{{ \Illuminate\Support\Carbon::parse($product->tanggal_tutup_po)->format('d M Y, H:i') }} WIB</strong></span>
                    @endif
                </div>
            </div>

            {{-- Form Pilih Variant (Warna) -> Detail (Ukuran/Spesifikasi) & Tambah ke Keranjang --}}
            @if ($activeVariants->isNotEmpty())
                <form id="add-to-cart-form"
                      action="{{ $cartStoreUrl }}"
                      method="POST"
                      data-product-id="{{ $product->id }}"
                      data-endpoint-template="{{ url('/api/products/' . $product->id . '/variants/__VARIANT_ID__') }}"
                      class="mt-6 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" id="selected-variant-id" value="{{ $firstVariant->id }}">
                    <input type="hidden" name="product_variant_detail_id" id="selected-detail-id" value="{{ $firstDetail?->id }}">

                    {{-- Langkah 1: Pilih Varian (Warna / Motif) --}}
                    <div>
                        <p id="variant-label" class="mb-2 text-sm font-semibold text-tinta">1. Pilih Varian</p>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3" id="variant-options" role="group" aria-labelledby="variant-label">
                            @foreach ($activeVariants as $variant)
                                @php
                                    $isSelectedVariant = $firstVariant && $variant->id === $firstVariant->id;
                                    $variantHasStock = $variant->details->where('is_active', true)->contains($isDetailAvailable);
                                    $variantFotoUrl = $resolveFoto($variant->foto_varian);
                                @endphp
                                <button type="button"
                                        data-variant-id="{{ $variant->id }}"
                                        data-variant-foto="{{ $variantFotoUrl }}"
                                        aria-pressed="{{ $isSelectedVariant ? 'true' : 'false' }}"
                                        class="variant-btn min-h-11 border px-3 py-2.5 text-left text-sm {{ $isSelectedVariant ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-slate-500 bg-white text-tinta hover:border-shibori' }} {{ $variantHasStock ? '' : 'opacity-75' }}">
                                    <span class="block">{{ $variant->nama_varian }}</span>
                                    @if (! $variantHasStock)
                                        <span class="mt-0.5 block text-xs font-normal text-red-700">Stok Habis</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Langkah 2: Pilih Detail (Ukuran / Spesifikasi) --}}
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <p id="detail-label" class="text-sm font-semibold text-tinta">2. Pilih Ukuran / Spesifikasi</p>
                            <span id="variant-stock-badge"
                                  class="text-xs font-semibold {{ $firstAvailable ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ $firstDetail ? ($firstAvailable ? 'Tersedia' : 'Stok Habis') : 'Tidak Tersedia' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3" id="detail-options" role="group" aria-labelledby="detail-label">
                            @forelse ($firstDetails as $detail)
                                @php
                                    $isSelectedDetail = $firstDetail && $detail->id === $firstDetail->id;
                                    $detailHargaAsli = (int) $detail->harga_asli;
                                    $detailHargaPromo = $detail->harga_promo !== null ? (int) $detail->harga_promo : null;
                                    $detailHasDiscount = $detailHargaPromo !== null && $detailHargaPromo < $detailHargaAsli;
                                    $detailHargaAktif = $detailHasDiscount ? $detailHargaPromo : $detailHargaAsli;
                                    $detailAvailable = $isDetailAvailable($detail);
                                @endphp
                                <button type="button"
                                        data-detail-id="{{ $detail->id }}"
                                        aria-pressed="{{ $isSelectedDetail ? 'true' : 'false' }}"
                                        class="detail-btn min-h-11 border px-3 py-2 text-left text-sm {{ $isSelectedDetail ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-slate-500 bg-white text-tinta hover:border-shibori' }} {{ $detailAvailable ? '' : 'opacity-75' }}">
                                    <span class="block">{{ $detail->spesifikasi }}</span>
                                    <span class="mt-0.5 block text-xs font-normal tabular-nums text-tinta">
                                        Rp {{ number_format($detailHargaAktif, 0, ',', '.') }}
                                    </span>
                                    @if ($detailHasDiscount)
                                        <span class="block text-xs font-normal tabular-nums text-badan line-through">
                                            Rp {{ number_format($detailHargaAsli, 0, ',', '.') }}
                                        </span>
                                    @endif
                                    @if (! $detailAvailable)
                                        <span class="block text-xs font-medium text-red-600">Habis</span>
                                    @endif
                                </button>
                            @empty
                                <p class="col-span-full text-xs text-badan">Spesifikasi / ukuran belum diatur untuk varian ini.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Input Jumlah (Qty) --}}
                    <div>
                        <label for="order-qty" class="block text-sm font-semibold text-tinta">
                            Jumlah Pesanan
                            <span id="max-qty-hint" class="text-xs font-normal text-badan">
                                {{ $firstAvailable ? '(Maks. ' . $firstMaxQty . ' pcs/order)' : '(Stok spesifikasi habis)' }}
                            </span>
                        </label>
                        <div class="mt-2 flex items-center gap-3">
                            <input type="number"
                                   id="order-qty"
                                   name="qty"
                                   value="{{ $firstCanOrder ? 1 : 0 }}"
                                   min="1"
                                   max="{{ $firstMaxQty > 0 ? $firstMaxQty : 1 }}"
                                   {{ $firstCanOrder ? '' : 'disabled' }}
                                   class="min-h-11 w-28 border border-slate-500 bg-white px-3 py-2 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori disabled:bg-slate-100 disabled:text-badan">
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="pt-2">
                        @auth
                            <button type="submit"
                                    id="submit-cart-btn"
                                    {{ $firstCanOrder ? '' : 'disabled' }}
                                    class="flex min-h-11 w-full items-center justify-center bg-shibori px-6 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-700">
                                {{ $firstCanOrder ? 'Tambah ke Keranjang Pre-Order' : (! $firstDetail ? 'Spesifikasi Belum Tersedia' : ($firstAvailable ? 'Pre-Order Ditutup' : 'Stok Habis')) }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                               class="flex min-h-11 w-full items-center justify-center bg-shibori px-6 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta">
                                Masuk untuk Memesan Pre-Order
                            </a>
                        @endauth
                    </div>
                </form>
            @else
                <div class="mt-6 border border-garis bg-shibori-muda px-4 py-3 text-sm text-badan">
                    Saat ini tidak ada varian aktif yang tersedia untuk produk ini.
                </div>
            @endif

            {{-- Narasi & Isi Paket --}}
            <div class="mt-8 space-y-4 border-t border-garis pt-6 text-sm leading-relaxed text-badan">
                @if ($product->narasi)
                    <div>
                        <h2 class="font-serif text-lg font-semibold text-tinta">Tentang Koleksi Ini</h2>
                        <p class="mt-1 whitespace-pre-line">{{ $product->narasi }}</p>
                    </div>
                @endif

                @if ($product->isi_paket)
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