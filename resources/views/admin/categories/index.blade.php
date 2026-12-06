@extends('admin.layouts.app')

@section('title', 'Kategori Tag Produk')

@section('content')
<section>
    <h1>Multi-Tag Kategori Produk</h1>

    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <div>
            <label for="nama_kategori">Nama Kategori Baru *</label>
            <input type="text" id="nama_kategori" name="nama_kategori" value="{{ old('nama_kategori') }}" required>
            <button type="submit">+ Simpan</button>
            @error('nama_kategori')
            <span>{{ $message }}</span>
            @enderror
            @error('slug')
            <span>{{ $message }}</span>
            @enderror
        </div>
    </form>
</section>

<section>
    <table>
        <thead>
            <tr>
                <th>Nama Kategori</th>
                <th>Slug</th>
                <th>Jumlah Produk</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
            <tr>
                <td>
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                        @csrf
                        @method('PUT')
                        <label for="kategori_{{ $category->id }}">Nama Kategori</label>
                        <input type="text" id="kategori_{{ $category->id }}" name="nama_kategori" value="{{ $category->nama_kategori }}" required>
                        <button type="submit">Update</button>
                    </form>
                </td>
                <td>{{ $category->slug }}</td>
                <td>{{ $category->products_count }} produk</td>
                <td>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->nama_kategori }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4">Belum ada kategori tag yang dibuat.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
