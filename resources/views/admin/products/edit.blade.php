@extends('admin.layouts.app')

@section('title', 'Edit Katalog Produk')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans">
    <div class="mb-4">
        <a href="{{ route('admin.products.index') }}" class="text-xs text-gray-500 hover:text-neutral-900">&larr; Kembali ke Daftar Katalog</a>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-xs p-6">
        <div class="pb-4 mb-6 border-b border-gray-200">
            <h1 class="text-lg font-bold">Tambah / Edit Katalog: {{ $product->nama_produk }}</h1>
        </div>

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.products._form')

            <div class="flex justify-end items-center gap-3 mt-6 pt-5 border-t border-gray-200">
                <a href="{{ route('admin.products.index') }}"
                   class="px-4 py-2 text-sm font-medium border border-gray-300 rounded-lg hover:bg-gray-100">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2 text-sm font-medium bg-neutral-900 hover:bg-neutral-800 text-white rounded-lg">
                    Simpan Katalog
                </button>
            </div>
        </form>
    </div>
</div>
@endsection