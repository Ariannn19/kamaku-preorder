@extends('admin.layouts.app')

@section('title', 'Tambah Event')

@section('content')
<div class="max-w-3xl mx-auto p-6 text-neutral-900 font-sans">
    <nav aria-label="Breadcrumb" class="mb-4">
        <a href="{{ route('admin.events.index') }}" class="text-xs text-gray-500 hover:text-neutral-900">
            &larr; Kembali ke Master Event
        </a>
    </nav>

    <div class="bg-white border border-gray-200 rounded-xl p-6">
        <div class="pb-4 mb-6 border-b border-gray-200">
            <h1 class="text-lg font-bold">Tambah Event Baru</h1>
            <p class="text-xs text-gray-500 mt-0.5">Isi periode pelaksanaan event dan lokasi booth pengambilan OTS.</p>
        </div>

        <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label for="nama_event" class="block text-xs font-medium text-gray-700 mb-1.5">Nama Event *</label>
                <input type="text" id="nama_event" name="nama_event" value="{{ old('nama_event') }}" required
                       placeholder="Contoh: Bandung Fashion Week 2026"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                @error('nama_event')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tanggal_mulai" class="block text-xs font-medium text-gray-700 mb-1.5">Tanggal Mulai *</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                    @error('tanggal_mulai')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="tanggal_berakhir" class="block text-xs font-medium text-gray-700 mb-1.5">Tanggal Berakhir *</label>
                    <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                    @error('tanggal_berakhir')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div>
                <label for="lokasi_booth_ots" class="block text-xs font-medium text-gray-700 mb-1.5">Lokasi Booth OTS *</label>
                <input type="text" id="lokasi_booth_ots" name="lokasi_booth_ots" value="{{ old('lokasi_booth_ots') }}" required
                       placeholder="Contoh: Trans Convention Centre, Booth A-12"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                @error('lokasi_booth_ots')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="deskripsi" class="block text-xs font-medium text-gray-700 mb-1.5">Deskripsi Event</label>
                <textarea id="deskripsi" name="deskripsi" rows="4"
                          placeholder="Catatan jadwal operasional booth atau informasi tambahan untuk pelanggan..."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="banner_event" class="block text-xs font-medium text-gray-700 mb-1.5">Banner Event (JPG/PNG/WEBP, Maks 2MB)</label>
                <input type="file" id="banner_event" name="banner_event" accept="image/jpeg,image/png,image/webp"
                       class="w-full border border-dashed border-gray-300 rounded-lg px-3 py-2.5 text-xs text-gray-600 bg-gray-50/50">
                @error('banner_event')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex justify-end items-center gap-3 pt-4 border-t border-gray-200">
                <a href="{{ route('admin.events.index') }}"
                   class="px-4 py-2 text-sm font-medium border border-gray-300 rounded-lg hover:bg-gray-100">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2 text-sm font-medium bg-neutral-900 hover:bg-neutral-800 text-white rounded-lg">
                    Simpan Event
                </button>
            </div>
        </form>
    </div>
</div>
@endsection