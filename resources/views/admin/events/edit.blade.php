@extends('admin.layouts.app')

@section('title', 'Edit Event')

@section('content')
<section>
    <nav aria-label="Breadcrumb">
        <a href="{{ route('admin.events.index') }}">&larr; Kembali ke Master Event</a>
    </nav>

    <h1>Edit Event: {{ $event->nama_event }}</h1>

    <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div>
            <label for="nama_event">Nama Event *</label>
            <input type="text" id="nama_event" name="nama_event" value="{{ old('nama_event', $event->nama_event) }}" required>
            @error('nama_event')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="tanggal_mulai">Tanggal Mulai *</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $event->tanggal_mulai->format('Y-m-d')) }}" required>
            @error('tanggal_mulai')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="tanggal_berakhir">Tanggal Berakhir *</label>
            <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir', $event->tanggal_berakhir->format('Y-m-d')) }}" required>
            @error('tanggal_berakhir')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="lokasi_booth_ots">Lokasi Booth OTS *</label>
            <input type="text" id="lokasi_booth_ots" name="lokasi_booth_ots" value="{{ old('lokasi_booth_ots', $event->lokasi_booth_ots) }}" required>
            @error('lokasi_booth_ots')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="deskripsi">Deskripsi Event</label>
            <textarea id="deskripsi" name="deskripsi" rows="4">{{ old('deskripsi', $event->deskripsi) }}</textarea>
            @error('deskripsi')
            <span>{{ $message }}</span>
            @enderror
        </div>

        @if ($event->banner_event)
        <div>
            <p>Banner Saat Ini:</p>
            <img src="{{ asset('storage/' . $event->banner_event) }}" alt="Banner {{ $event->nama_event }}">
            <label for="hapus_banner">
                <input type="checkbox" id="hapus_banner" name="hapus_banner" value="1">
                Hapus banner saat ini
            </label>
        </div>
        @endif

        <div>
            <label for="banner_event">Ganti Banner Event (JPG/PNG/WEBP, Maks 2MB)</label>
            <input type="file" id="banner_event" name="banner_event" accept="image/jpeg,image/png,image/webp">
            @error('banner_event')
            <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <button type="submit">Perbarui Event</button>
            <a href="{{ route('admin.events.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
