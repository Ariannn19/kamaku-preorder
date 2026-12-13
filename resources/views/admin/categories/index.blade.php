@extends('admin.layouts.app')

@section('title', 'Kategori Tag Produk')

@section('content')
<div class="mx-auto max-w-5xl space-y-6 font-sans text-tinta">
    <div class="border-b border-garis pb-5">
        <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Manajemen Kategori (Multi-Tag)</h1>
        <p class="mt-1.5 text-sm text-badan">Tambahkan, ubah, atau hapus tag kategori yang digunakan pada etalase dan formulir produk.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="border border-red-400 bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Tambah Kategori Baru --}}
    <div class="border border-garis bg-white p-5">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="nama_kategori" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                    Nama Kategori Baru <span aria-hidden="true" class="text-red-700">*</span>
                </label>
                <input type="text"
                       id="nama_kategori"
                       name="nama_kategori"
                       value="{{ old('nama_kategori') }}"
                       placeholder="Contoh: Batik Cap, Outerwear..."
                       required
                       class="mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
            </div>
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                <span aria-hidden="true">+</span>
                <span>Tambah Tag</span>
            </button>
        </form>
    </div>

    {{-- Tabel Daftar Kategori --}}
    <div class="border border-garis bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-6 py-3.5">Nama Kategori</th>
                        <th scope="col" class="px-4 py-3.5">Slug</th>
                        <th scope="col" class="px-4 py-3.5">Jumlah Produk</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-kanvas">
                            <td class="px-6 py-3">
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text"
                                           name="nama_kategori"
                                           value="{{ $category->nama_kategori }}"
                                           required
                                           aria-label="Nama Kategori {{ $category->nama_kategori }}"
                                           class="min-h-11 w-52 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                                    <button type="submit"
                                            class="inline-flex min-h-11 items-center border border-garis bg-white px-3.5 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                        Update
                                    </button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-badan">{{ $category->slug }}</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums text-tinta">
                                {{ $category->products_count ?? $category->products->count() }} produk
                            </td>
                            <td class="whitespace-nowrap px-6 py-3 text-right">
                                <form method="POST"
                                      action="{{ route('admin.categories.destroy', $category) }}"
                                      class="inline"
                                      onsubmit="return confirm('Hapus kategori {{ $category->nama_kategori }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex min-h-11 items-center border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-badan">Belum ada kategori produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection