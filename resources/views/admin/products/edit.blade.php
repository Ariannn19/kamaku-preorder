@extends('admin.layouts.app')

@section('title', 'Edit Katalog Produk')

@section('content')
<div class="mx-auto max-w-6xl space-y-5 font-sans text-tinta">
    <nav aria-label="Breadcrumb" class="text-xs text-badan">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('admin.products.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Daftar Katalog</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-medium text-tinta">Edit Katalog</li>
        </ol>
    </nav>

    <div class="border border-garis bg-white p-6">
        <div class="mb-6 border-b border-garis pb-4">
            <h1 class="font-serif text-2xl font-semibold text-tinta">Edit Katalog: {{ $product->nama_produk }}</h1>
            <p class="mt-1 text-xs text-badan">Perbarui informasi katalog, jadwal pre-order, kuota, dan harga varian produk.</p>
        </div>

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.products._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-garis pt-5">
                <a href="{{ route('admin.products.index') }}"
                   class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-medium text-tinta transition-colors hover:bg-shibori-muda">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex min-h-11 items-center bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                    Simpan Katalog
                </button>
            </div>
        </form>
    </div>
</div>
@endsection