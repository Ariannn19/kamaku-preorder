@extends('admin.layouts.app')

@section('title', 'Tambah Produk')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 font-sans text-tinta">
    <nav aria-label="Breadcrumb" class="text-xs text-badan">
        <ol class="flex flex-wrap items-center gap-2">
            <li>
                <a href="{{ route('admin.products.index') }}"
                   class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">
                    Daftar Produk
                </a>
            </li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-medium text-tinta">Tambah Produk</li>
        </ol>
    </nav>

    <div class="border border-garis bg-white p-6">
        <div class="mb-6 border-b border-garis pb-4">
            <h1 class="font-serif text-2xl font-semibold text-tinta">Tambah Produk</h1>
            <p class="mt-1 text-xs text-badan">
                Lengkapi informasi produk, kontrol buka/tutup PO, serta susunan variant dan detail produk.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" id="productForm" class="space-y-6">
            @csrf

            @include('admin.products._form', [
                'product' => new \App\Models\Product(),
                'isEdit' => false,
            ])

            <div class="flex flex-col justify-between gap-3 border-t border-garis pt-5 sm:flex-row sm:items-center">
                <div id="formSummary" class="font-mono text-xs font-semibold tabular-nums text-tinta"></div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.products.index') }}"
                       class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-medium text-tinta transition-colors hover:bg-shibori-muda">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex min-h-11 items-center bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                        Simpan Produk
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
