@extends('admin.layouts.app')

@section('title', 'Kategori Tag Produk')

@section('content')
<div class="max-w-5xl mx-auto p-6 text-neutral-900 font-sans">
    <div class="pb-5 mb-6 border-b border-gray-200">
        <h1 class="text-2xl font-bold tracking-tight">Manajemen Kategori (Multi-Tag)</h1>
        <p class="text-sm text-gray-500 mt-0.5">Tambahkan, ubah, atau hapus tag kategori yang digunakan pada etalase dan formulir produk.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 p-4 rounded-lg border border-red-300 bg-red-50 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Tambah Kategori Baru --}}
    <div class="bg-white border border-gray-200 rounded-xl p-5 mb-6">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="nama_kategori" class="block text-xs font-medium text-gray-700 mb-1.5">Nama Kategori Baru *</label>
                <input type="text" id="nama_kategori" name="nama_kategori" value="{{ old('nama_kategori') }}"
                       placeholder="Contoh: Batik Cap, Outerwear..." required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
            </div>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-1.5 bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium px-4 py-2 rounded-lg">
                <span>+</span>
                <span>Tambah Tag</span>
            </button>
        </form>
    </div>

    {{-- Tabel Daftar Kategori --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/70 text-xs font-medium text-gray-500">
                        <th class="py-3.5 px-6">Nama Kategori</th>
                        <th class="py-3.5 px-4">Slug</th>
                        <th class="py-3.5 px-4">Jumlah Produk</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($categories as $category)
                        <tr class="hover:bg-gray-50/60">
                            <td class="py-3 px-6">
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="nama_kategori" value="{{ $category->nama_kategori }}" required
                                           aria-label="Nama Kategori"
                                           class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-48 focus:outline-none focus:border-neutral-900">
                                    <button type="submit"
                                            class="px-3 py-1.5 text-xs font-medium border border-gray-300 rounded-lg hover:bg-gray-100">
                                        Update
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-xs text-gray-500 font-mono">{{ $category->slug }}</td>
                            <td class="py-3 px-4 text-sm text-gray-700">
                                {{ $category->products_count ?? $category->products->count() }} produk
                            </td>
                            <td class="py-3 px-6 text-right">
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline"
                                      onsubmit="return confirm('Hapus kategori {{ $category->nama_kategori }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 text-xs font-medium border border-gray-300 text-red-600 rounded-lg hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 px-6 text-center text-sm text-gray-500">Belum ada kategori produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection