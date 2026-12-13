@extends('layouts.app')

@section('title', 'KamaKu | Katalog Batik Pre-Order')
@section('description', 'Katalog batik pre-order KamaKu. Lihat produk pilihan dan jadwal PO.')

@section('content')
    @php
        $banner = file_exists(public_path('images/banner-kamaku.jpg')) ? asset('images/banner-kamaku.jpg') : null;
    @endphp

    <x-hero-banner :image="$banner">
        <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white underline-offset-4 hover:bg-shibori-tua hover:underline active:bg-tinta">Lihat Katalog Produk</a>
    </x-hero-banner>

    <section aria-labelledby="produk-pilihan" class="mt-12">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
            <div>
                <h2 id="produk-pilihan" class="font-serif text-2xl font-semibold text-tinta">Produk Pilihan</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-12 bg-shibori"></span>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-tinta underline underline-offset-4 hover:text-shibori">Semua produk</a>
        </div>

        @if ($featuredProducts->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
                @foreach ($featuredProducts as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @else
            <div class="mt-6 border border-garis bg-white p-6">
                <p class="text-base font-medium text-tinta">Belum ada produk pilihan.</p>
                <p class="mt-1 max-w-prose text-sm text-badan">Produk akan tampil di sini setelah dipilih untuk ditampilkan. Sementara itu, seluruh produk bisa dilihat di katalog.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">Buka Katalog</a>
            </div>
        @endif
    </section>
@endsection
