@extends('admin.layouts.app')

@section('title', 'Tambah Katalog Produk')

@section('content')
<div class="mx-auto max-w-6xl space-y-5 font-sans text-tinta">
    <nav aria-label="Breadcrumb" class="text-xs text-badan">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('admin.products.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Daftar Katalog</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-medium text-tinta">Tambah Katalog Produk</li>
        </ol>
    </nav>

    <div class="border border-garis bg-white p-6">
        <div class="mb-6 border-b border-garis pb-4">
            <h1 class="font-serif text-2xl font-semibold text-tinta">Tambah Katalog Produk Full Pre-Order</h1>
            <p class="mt-1 text-xs text-badan">Lengkapi informasi produk, jadwal buka-tutup PO, dan daftar varian warna serta ukuran.</p>
        </div>

        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf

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