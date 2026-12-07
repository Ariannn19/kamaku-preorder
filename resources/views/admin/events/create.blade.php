@extends('admin.layouts.app')

@section('title', 'Tambah Event')

@section('content')
<section>
    <nav aria-label="Breadcrumb">
        <a href="{{ route('admin.events.index') }}">&larr; Kembali ke Master Event</a>
    </nav>

    <h1>Tambah Event Baru</h1>

    <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data">
        @csrf

        <div>
            <label for="nama_event">Nama Event *</label>
            <input type="text" id="nama_event" name="nama_event" value="{{ old('nama_event') }}" required>
            @error('nama_event')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="tanggal_mulai">Tanggal Mulai *</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required>
            @error('tanggal_mulai')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="tanggal_berakhir">Tanggal Berakhir *</label>
            <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir') }}" required>
            @error('tanggal_berakhir')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="lokasi_booth_ots">Lokasi Booth OTS *</label>
            <input type="text" id="lokasi_booth_ots" name="lokasi_booth_ots" value="{{ old('lokasi_booth_ots') }}" required>
            @error('lokasi_booth_ots')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="deskripsi">Deskripsi Event</label>
            <textarea id="deskripsi" name="deskripsi" rows="4">{{ old('deskripsi') }}</textarea>
            @error('deskripsi')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="banner_event">Banner Event (JPG/PNG/WEBP, Maks 2MB)</label>
            <input type="file" id="banner_event" name="banner_event" accept="image/jpeg,image/png,image/webp">
            @error('banner_event')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <button type="submit">Simpan Event</button>
            <a href="{{ route('admin.events.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
