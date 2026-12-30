@extends('admin.layouts.app')

@section('title', 'Tambah Event')

@section('content')
@php
$inputClass = 'mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';
@endphp

<div class="mx-auto max-w-3xl space-y-5 font-sans text-tinta">
    <nav aria-label="Breadcrumb" class="text-xs text-badan">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('admin.events.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Master Event</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-medium text-tinta">Tambah Event Baru</li>
        </ol>
    </nav>

    <div class="border border-garis bg-white p-6">
        <div class="mb-6 border-b border-garis pb-4">
            <h1 class="font-serif text-2xl font-semibold text-tinta">Tambah Event Baru</h1>
            <p class="mt-1 text-xs text-badan">Isi periode pelaksanaan event dan lokasi booth pengambilan OTS. Isian bertanda bintang wajib diisi.</p>
        </div>

        <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="nama_event" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                    Nama Event <span aria-hidden="true" class="text-red-700">*</span>
                </label>
                <input type="text"
                    id="nama_event"
                    name="nama_event"
                    value="{{ old('nama_event') }}"
                    required
                    @error('nama_event') aria-invalid="true" aria-describedby="error-nama_event" @enderror
                    placeholder="Contoh: Bandung Fashion Week 2026"
                    class="{{ $inputClass }}">
                @error('nama_event')
                <span id="error-nama_event" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                        Waktu Mulai (WIB) <span aria-hidden="true" class="text-red-700">*</span>
                    </label>
                    <input type="datetime-local"
                        id="tanggal_mulai"
                        name="tanggal_mulai"
                        value="{{ old('tanggal_mulai') }}"
                        required
                        @error('tanggal_mulai') aria-invalid="true" aria-describedby="error-tanggal_mulai" @enderror
                        class="{{ $inputClass }}">
                    @error('tanggal_mulai')
                    <span id="error-tanggal_mulai" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="tanggal_berakhir" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                        Waktu Berakhir (WIB) <span aria-hidden="true" class="text-red-700">*</span>
                    </label>
                    <input type="datetime-local"
                        id="tanggal_berakhir"
                        name="tanggal_berakhir"
                        value="{{ old('tanggal_berakhir') }}"
                        required
                        @error('tanggal_berakhir') aria-invalid="true" aria-describedby="error-tanggal_berakhir" @enderror
                        class="{{ $inputClass }}">
                    @error('tanggal_berakhir')
                    <span id="error-tanggal_berakhir" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div>
                <label for="lokasi_booth_ots" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                    Lokasi Booth OTS <span aria-hidden="true" class="text-red-700">*</span>
                </label>
                <input type="text"
                    id="lokasi_booth_ots"
                    name="lokasi_booth_ots"
                    value="{{ old('lokasi_booth_ots') }}"
                    required
                    @error('lokasi_booth_ots') aria-invalid="true" aria-describedby="error-lokasi_booth_ots" @enderror
                    placeholder="Contoh: Trans Convention Centre, Booth A-12"
                    class="{{ $inputClass }}">
                @error('lokasi_booth_ots')
                <span id="error-lokasi_booth_ots" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <input type="hidden" name="is_po_open" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-tinta">
                    <input type="checkbox" name="is_po_open" value="1" @checked(old('is_po_open') !==null ? filter_var(old('is_po_open'), FILTER_VALIDATE_BOOLEAN) : true)>
                    <span>Pre-Order Event Dibuka</span>
                </label>
                @error('is_po_open')
                <span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="deskripsi" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Deskripsi Event</label>
                <textarea id="deskripsi"
                    name="deskripsi"
                    rows="4"
                    @error('deskripsi') aria-invalid="true" aria-describedby="error-deskripsi" @enderror
                    placeholder="Catatan jadwal operasional booth atau informasi tambahan untuk pelanggan..."
                    class="mt-1.5 w-full border border-slate-500 bg-white p-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                <span id="error-deskripsi" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="banner_event" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Banner Event (JPG/PNG/WEBP, Maks 2MB)</label>
                <input type="file"
                    id="banner_event"
                    name="banner_event"
                    accept="image/jpeg,image/png,image/webp"
                    @error('banner_event') aria-invalid="true" aria-describedby="error-banner_event" @enderror
                    class="mt-1.5 w-full border border-dashed border-slate-500 bg-kanvas px-3 py-3 text-xs text-badan file:mr-3 file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-tinta">
                @error('banner_event')
                <span id="error-banner_event" role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-garis pt-5">
                <a href="{{ route('admin.events.index') }}"
                    class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-medium text-tinta transition-colors hover:bg-shibori-muda">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex min-h-11 items-center bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                    Simpan Event
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
